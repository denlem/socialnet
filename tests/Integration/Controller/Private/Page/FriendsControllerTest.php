<?php
declare(strict_types = 1);

namespace App\Tests\Integration\Controller\Private\Page;

use App\Controller\Private\Page\FriendsController;
use App\Entity\Friendship;
use App\Entity\User;
use App\Repository\LevelRepository;
use App\Repository\UserRepository;
use App\Responder\Private\Page\FriendsResponder;
use App\Service\Image\UserImageUploader\BaseImageUploader;
use App\Service\Notification\Notificator;
use App\Service\ResponseDataCreator\LevelCreator;
use App\Service\ResponseDataCreator\UserImageUrlCreator;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FriendsControllerTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Connection $conn;

    private UserRepository $userRepo;

    private FriendsController $controller;
    private FriendsResponder $responder;

    private UserResponseCreator $userResponseCreator;
    private UserImageUrlCreator $userImageUrlCreator;

    /** @var BaseImageUploader&MockObject */
    private $uploaderMock;

    /** @var Notificator&MockObject */
    private $notificatorMock;

    private User $user1;
    private User $user2;
    private User $user3;
    private User $user4;
    private User $user5;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $c = self::getContainer();

        $this->em   = $c->get(EntityManagerInterface::class);
        $this->conn = $this->em->getConnection();
        $this->conn->beginTransaction();

        $this->userRepo       = $c->get(UserRepository::class);
        $this->responder      = $c->get(FriendsResponder::class);
        $this->controller     = new FriendsController();

        // Моки
        $this->uploaderMock = $this->getMockBuilder(BaseImageUploader::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getUserImagesUrl'])
            ->getMock();

        // Стабильный формат пути без разбиения ID на подпапки
        $this->uploaderMock
            ->method('getUserImagesUrl')
            ->willReturnCallback(static function (int $userId, string $folder): string {
                return "/images/users/{$userId}/{$folder}/";
            });

        $this->notificatorMock = $this->createMock(Notificator::class);
        $this->notificatorMock->method('getUserNotifications')->willReturn(['n1', 'n2']);

        // Собираем UserResponseCreator С ОБОИМИ зависимостями
        /** @var LevelRepository $levelRepo */
        $levelRepo = $c->get(LevelRepository::class);
        $levelCreator = new LevelCreator($levelRepo);
        $this->userImageUrlCreator = new UserImageUrlCreator($this->uploaderMock);
        $this->userResponseCreator = new UserResponseCreator($this->userImageUrlCreator, $levelCreator);

        // Пользователи
        $this->user1 = (new User())
            ->setEmail('u1@example.test')->setUsername('user1')->setPassword('x')
            ->setRoles(['ROLE_USER'])->setImageUrl('')->setImageSmallUrl(null);

        $this->user2 = (new User())
            ->setEmail('u2@example.test')->setUsername('user2')->setPassword('x')
            ->setRoles(['ROLE_USER'])->setImageUrl('avatar2.png')->setImageSmallUrl('avatar2_small.png');

        $this->user3 = (new User())
            ->setEmail('u3@example.test')->setUsername('user3')->setPassword('x')
            ->setRoles(['ROLE_USER'])->setImageUrl('avatar3.png')->setImageSmallUrl('avatar3_small.png');

        $this->user4 = (new User())
            ->setEmail('u4@example.test')->setUsername('user4')->setPassword('x')
            ->setRoles(['ROLE_USER'])->setImageUrl('')->setImageSmallUrl(null);

        $this->user5 = (new User())
            ->setEmail('u5@example.test')->setUsername('user5')->setPassword('x')
            ->setRoles(['ROLE_USER'])->setImageUrl('avatar5.png')->setImageSmallUrl('avatar5_small.png');

        foreach ([$this->user1, $this->user2, $this->user3, $this->user4, $this->user5] as $u) {
            $this->em->persist($u);
        }
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        try {
            if ($this->conn->isTransactionActive()) {
                $this->conn->rollBack();
            }
        } finally {
            $this->em->close();
        }
        parent::tearDown();
    }

    private function callController(?int $targetUserId, User $selfUser): array
    {
        // порядок аргументов как в FriendsController::__invoke
        return ($this->controller)(
            $targetUserId,
            $this->responder,
            $this->userRepo,
            $this->userResponseCreator,
            $this->userImageUrlCreator,     // <-- 5-й аргумент именно UserImageUrlCreator
            $this->notificatorMock,         // <-- 6-й аргумент Notificator
            $selfUser
        );
    }

    public function testReturnsEmptyFriendListForUserWithNoFriends(): void
    {
        $out = $this->callController(null, $this->user1);

        self::assertIsArray($out);
        self::assertSame($this->user1->getId(), $out['selfUser']['id']);
        self::assertSame($this->user1->getId(), $out['userData']['id']);
        self::assertSame(['n1','n2'], $out['notifications']);
        self::assertSame([], $out['friends']);
    }

    public function testReturnsFriendListWithAcceptedFriends(): void
    {
        // accepted: user1 <-> user2
        $f = (new Friendship())
            ->setRequester($this->user1)
            ->setReceiver($this->user2)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(true)
            ->setIsRecieverSubmit(true);
        $this->em->persist($f);
        $this->em->flush();

        $out = $this->callController(null, $this->user1);

        self::assertNotEmpty($out['friends']);
        $friend = $out['friends'][0];

        self::assertSame('accepted', $friend['status']);
        self::assertSame($this->user2->getId(), $friend['userId']);
        self::assertSame($this->user2->getUsername(), $friend['username']);

        $base = "/images/users/{$this->user2->getId()}/profile/";
        self::assertSame($base.$this->user2->getImageSmallUrl(), $friend['imageSmallUrl']);
        self::assertArrayNotHasKey('isRequester', $friend);
    }

    public function testReturnsFriendListWithPendingRequestsForInitiator(): void
    {
        // pending: user1 -> user3
        $f = (new Friendship())
            ->setRequester($this->user1)
            ->setReceiver($this->user3)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(true)
            ->setIsRecieverSubmit(false);
        $this->em->persist($f);
        $this->em->flush();

        $out = $this->callController(null, $this->user1);

        self::assertNotEmpty($out['friends']);
        $friend = $out['friends'][0];

        self::assertSame('pending', $friend['status']);
        self::assertSame($this->user3->getId(), $friend['userId']);
        self::assertSame($this->user3->getUsername(), $friend['username']);

        $base = "/images/users/{$this->user3->getId()}/profile/";
        self::assertSame($base.$this->user3->getImageSmallUrl(), $friend['imageSmallUrl']);
        self::assertTrue($friend['isRequester']);
    }

    public function testReturnsFriendListWithPendingRequestsForReceiver(): void
    {
        // pending входящий: user4 -> user1
        $f = (new Friendship())
            ->setRequester($this->user4)
            ->setReceiver($this->user1)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(true)
            ->setIsRecieverSubmit(false);
        $this->em->persist($f);
        $this->em->flush();

        $out = $this->callController(null, $this->user1);

        self::assertNotEmpty($out['friends']);
        $friend = $out['friends'][0];

        self::assertSame('pending', $friend['status']);
        self::assertSame($this->user4->getId(), $friend['userId']);
        self::assertSame($this->user4->getUsername(), $friend['username']);

        self::assertNotSame('', (string)$friend['imageSmallUrl']);
    }

    public function testViewingAnotherUsersFriendsList(): void
    {
        // user1 <-> user4 accepted, и у user4 -> user5 pending
        $f1 = (new Friendship())
            ->setRequester($this->user1)
            ->setReceiver($this->user4)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(true)
            ->setIsRecieverSubmit(true);

        $f2 = (new Friendship())
            ->setRequester($this->user4)
            ->setReceiver($this->user5)
            ->setCreatedAt(new \DateTime())
            ->setIsRequesterSubmit(true)
            ->setIsRecieverSubmit(false);

        $this->em->persist($f1);
        $this->em->persist($f2);
        $this->em->flush();

        // Смотрим друзей user4, от лица user1
        $out = $this->callController($this->user4->getId(), $this->user1);

        self::assertSame($this->user1->getId(), $out['selfUser']['id']);
        self::assertSame($this->user4->getId(), $out['userData']['id']);

        self::assertCount(2, $out['friends']);
        $byId = [];
        foreach ($out['friends'] as $fr) {
            $byId[$fr['userId']] = $fr;
        }

        // user1 — accepted
        self::assertArrayHasKey($this->user1->getId(), $byId);
        $fAcc = $byId[$this->user1->getId()];
        self::assertSame('accepted', $fAcc['status']);
        self::assertArrayNotHasKey('isRequester', $fAcc);

        // user5 — pending (инициатор user4)
        self::assertArrayHasKey($this->user5->getId(), $byId);
        $fPend = $byId[$this->user5->getId()];
        self::assertSame('pending', $fPend['status']);
        self::assertTrue($fPend['isRequester']);

        $base5 = "/images/users/{$this->user5->getId()}/profile/";
        self::assertSame($base5.$this->user5->getImageSmallUrl(), $fPend['imageSmallUrl']);
    }
}
