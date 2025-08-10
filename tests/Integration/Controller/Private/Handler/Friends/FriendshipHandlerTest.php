<?php
declare(strict_types = 1);

namespace App\Tests\Integration\Controller\Private\Handler\Friends;

use App\Controller\Private\Handler\Friends\FriendshipHandler;
use App\Responder\Private\Handler\Friendship\FriendshipHandlerResponder;
use App\Entity\User;
use App\Entity\Friendship;
use App\Repository\FriendshipRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FriendshipHandlerTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Connection $conn;
    private FriendshipRepository $friendshipRepository;
    private FriendshipHandlerResponder $responder;
    private User $user1;
    private User $user2;
    private FriendshipHandler $friendshipHandler;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $container = self::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->conn = $this->em->getConnection();
        // Начинаем транзакцию, чтобы изолировать изменения БД для этого теста
        $this->conn->beginTransaction();

        // Создаём двух тестовых пользователей в БД
        $this->user1 = (new User())
            ->setEmail('user1@example.test')
            ->setUsername('user1')
            ->setPassword('irrelevant')  // пароль не важен для теста
            ->setRoles(['ROLE_USER']);
        $this->user2 = (new User())
            ->setEmail('user2@example.test')
            ->setUsername('user2')
            ->setPassword('irrelevant')
            ->setRoles(['ROLE_USER']);

        $this->em->persist($this->user1);
        $this->em->persist($this->user2);
        $this->em->flush();

        $this->friendshipRepository = $container->get(FriendshipRepository::class);
        $this->responder = $container->get(FriendshipHandlerResponder::class);
        $this->friendshipHandler = new FriendshipHandler();
    }

    protected function tearDown(): void
    {
        try {
            // Откатываем транзакцию — БД возвращается в исходное состояние
            if ($this->conn->isTransactionActive()) {
                $this->conn->rollBack();
            }
        } finally {
            if (isset($this->em)) {
                $this->em->close();
            }
            unset(
                $this->responder,
                $this->friendshipRepository,
                $this->user1,
                $this->user2,
                $this->em,
                $this->conn,
                $this->friendshipHandler
            );
        }

        parent::tearDown();
    }

    public function testCannotFriendSelf(): void
    {
        // Попытка отправить запрос дружбы самому себе
        $request = Request::create('/private/friendship/request/' . $this->user1->getId(), 'POST');
        $response = ($this->friendshipHandler)($this->user1->getId(), $request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame('error', $data['error']);
        self::assertSame('Нельзя добавить в друзья самого себя.', $data['message']);
    }

    public function testFriendRequestAlreadyExistsThrowsException(): void
    {
        // Создаём в БД запись о том, что user1 уже отправил запрос user2
        $friendship = (new Friendship())
            ->setRequester($this->user1)
            ->setReceiver($this->user2)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(true)   // user1 отправил запрос
            ->setIsRecieverSubmit(false);  // user2 ещё не подтвердил
        $this->em->persist($friendship);
        $this->em->flush();

        $request = Request::create('/private/friendship/request/' . $this->user2->getId(), 'POST');
        $response = ($this->friendshipHandler)($this->user2->getId(), $request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame('error', $data['error']);
        self::assertSame('Запрос уже существует или вы уже друзья.', $data['message']);
        // Убеждаемся, что не появилась лишняя запись дружбы
        self::assertCount(1, $this->friendshipRepository->findAll());
    }

    public function testFriendRequestWhenAlreadyFriendsThrowsException(): void
    {
        // Создаём запись, где user1 и user2 уже друзья (оба подтверждения = true)
        $friendship = (new Friendship())
            ->setRequester($this->user1)
            ->setReceiver($this->user2)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(true)
            ->setIsRecieverSubmit(true);
        $this->em->persist($friendship);
        $this->em->flush();

        $request = Request::create('/private/friendship/request/' . $this->user2->getId(), 'POST');
        $response = ($this->friendshipHandler)($this->user2->getId(), $request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame('error', $data['error']);
        self::assertSame('Запрос уже существует или вы уже друзья.', $data['message']);
        // По-прежнему должна быть только одна запись дружбы
        self::assertCount(1, $this->friendshipRepository->findAll());
    }

    public function testFriendRequestWithDuplicateRecordsThrowsSystemError(): void
    {
        // Создаём две конфликтующие записи дружбы между теми же пользователями (эмуляция дубликатов)
        $friendship1 = (new Friendship())
            ->setRequester($this->user1)
            ->setReceiver($this->user2)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(false)  // user1 отписался (его флаг отключён)
            ->setIsRecieverSubmit(true);   // user2 всё ещё считает user1 другом
        $friendship2 = (new Friendship())
            ->setRequester($this->user2)
            ->setReceiver($this->user1)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(true)   // user2 отправил запрос или не отписывался
            ->setIsRecieverSubmit(false);  // user1 отписался
        $this->em->persist($friendship1);
        $this->em->persist($friendship2);
        $this->em->flush();

        $request = Request::create('/private/friendship/request/' . $this->user2->getId(), 'POST');
        $response = ($this->friendshipHandler)($this->user2->getId(), $request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame('error', $data['error']);
        self::assertSame('Системная ошибка. Задвоение записей в таблице дружбы', $data['message']);
    }

    public function testNewFriendRequestCreatesFriendshipSuccessfully(): void
    {
        // Новый запрос дружбы от user1 к user2 (не было предыдущих записей)
        $request = Request::create('/private/friendship/request/' . $this->user2->getId(), 'POST');
        $response = ($this->friendshipHandler)($this->user2->getId(), $request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame(['success' => 'ok'], $data);

        // Проверяем, что в базе данных появилась запись дружбы с правильными флагами
        $friendships = $this->friendshipRepository->findAll();
        self::assertCount(1, $friendships);
        $createdFriendship = $friendships[0];
        self::assertSame($this->user1->getId(), $createdFriendship->getRequester()->getId());
        self::assertSame($this->user2->getId(), $createdFriendship->getReceiver()->getId());
        self::assertTrue($createdFriendship->isRequesterSubmit());
        self::assertFalse($createdFriendship->isRecieverSubmit());
        // Пользователи ещё не должны отображаться друг у друга в списке подтверждённых друзей
        self::assertEmpty($this->friendshipRepository->findAcceptedFriendsIds($this->user1->getId()));
        self::assertEmpty($this->friendshipRepository->findAcceptedFriendsIds($this->user2->getId()));
    }

    public function testAcceptFriendRequestUpdatesExistingFriendship(): void
    {
        // Создаём исходный запрос дружбы от user2 к user1 (user1 ещё не подтвердил)
        $friendship = (new Friendship())
            ->setRequester($this->user2)
            ->setReceiver($this->user1)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(true)    // user2 отправил запрос
            ->setIsRecieverSubmit(false);   // user1 не подтвердил (ожидает)
        $this->em->persist($friendship);
        $this->em->flush();

        // Теперь user1 отправляет запрос дружбы user2, что должно засчитать подтверждение существующего запроса
        $request = Request::create('/private/friendship/request/' . $this->user2->getId(), 'POST');
        $response = ($this->friendshipHandler)($this->user2->getId(), $request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame(['success' => 'ok'], $data);

        // Проверяем, что существующая запись дружбы обновилась: оба флага подтверждения стали true
        $friendships = $this->friendshipRepository->findAll();
        self::assertCount(1, $friendships);
        $updatedFriendship = $friendships[0];
        self::assertTrue($updatedFriendship->isRequesterSubmit());
        self::assertTrue($updatedFriendship->isRecieverSubmit());
        // Теперь оба пользователя должны появиться друг у друга в списке подтверждённых друзей
        $acceptedByUser1 = $this->friendshipRepository->findAcceptedFriendsIds($this->user1->getId());
        $acceptedByUser2 = $this->friendshipRepository->findAcceptedFriendsIds($this->user2->getId());
        self::assertContains($this->user2->getId(), $acceptedByUser1);
        self::assertContains($this->user1->getId(), $acceptedByUser2);
    }

    public function testReFriendAfterUnfriendingRestoresFriendship(): void
    {
        // Создаём запись, где user1 и user2 были друзьями, но user1 удалил из друзей (его флаг=false)
        $friendship = (new Friendship())
            ->setRequester($this->user1)
            ->setReceiver($this->user2)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(false)   // user1 отписался (убрал из друзей)
            ->setIsRecieverSubmit(true);    // user2 всё ещё помечен как друг
        $this->em->persist($friendship);
        $this->em->flush();

        // User1 снова отправляет запрос user2 – дружба должна восстановиться
        $request = Request::create('/private/friendship/request/' . $this->user2->getId(), 'POST');
        $response = ($this->friendshipHandler)($this->user2->getId(), $request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame(['success' => 'ok'], $data);

        // Проверяем, что флаги дружбы снова стали true для обеих сторон
        $friendships = $this->friendshipRepository->findAll();
        self::assertCount(1, $friendships);
        $restoredFriendship = $friendships[0];
        self::assertTrue($restoredFriendship->isRequesterSubmit());
        self::assertTrue($restoredFriendship->isRecieverSubmit());
        // Оба пользователя вновь отображаются друг у друга среди подтверждённых друзей
        $acceptedByUser1 = $this->friendshipRepository->findAcceptedFriendsIds($this->user1->getId());
        $acceptedByUser2 = $this->friendshipRepository->findAcceptedFriendsIds($this->user2->getId());
        self::assertContains($this->user2->getId(), $acceptedByUser1);
        self::assertContains($this->user1->getId(), $acceptedByUser2);
    }

    public function testFriendRequestToNonexistentUserReturnsError(): void
    {
        // Попытка отправить запрос дружбы на несуществующий ID пользователя
        $nonexistentUserId = $this->user2->getId() + 100;
        $request = Request::create('/private/friendship/request/' . $nonexistentUserId, 'POST');
        $response = ($this->friendshipHandler)($nonexistentUserId, $request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame('error', $data['error']);
        // Сообщение об ошибке будет содержать текст исключения (например, нарушение внешнего ключа)
        self::assertArrayHasKey('message', $data);
        self::assertIsString($data['message']);
    }
}