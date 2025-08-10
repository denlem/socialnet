<?php
declare(strict_types=1);

namespace App\Tests\Integration\Responder\Public;

use App\Constants\ImagesConstant;
use App\Entity\User;
use App\Repository\LevelRepository;
use App\Repository\UserRepository;
use App\Responder\Public\UsersResponder;
use App\Service\Image\UserImageUploader\BaseImageUploader;
use App\Service\ResponseDataCreator\LevelCreator;
use App\Service\ResponseDataCreator\UserImageUrlCreator;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UsersResponderIntegrationTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Connection $conn;
    private UserRepository $userRepository;

    private UsersResponder $responder;

    private int $u1Id;
    private int $u2Id;

    private LevelCreator $levelCreator;
    private BaseImageUploader&MockObject $uploader;
    private UserImageUrlCreator $userImageUrlCreator;
    private UserResponseCreator $userResponseCreator;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();
        $container = self::getContainer();

        $this->em   = $container->get(EntityManagerInterface::class);
        $this->conn = $this->em->getConnection();

        // Начинаем транзакцию, чтобы изолировать изменения БД для этого теста
        $this->conn->beginTransaction();

        $levelRepository    = $container->get(LevelRepository::class);
        $this->levelCreator = new LevelCreator($levelRepository);
        $this->uploader     = $this->createMock(BaseImageUploader::class);

        /** @var UserRepository $userRepository */
        $this->userRepository = $container->get(UserRepository::class);

//        $this->em->createQuery('DELETE FROM App\Entity\User u')->execute();

        $u1 = (new User())
            ->setEmail('alice@example.test')
            ->setUsername('alice')
            ->setPassword('x')
            ->setRoles(['ROLE_USER'])
            ->setLevelPoints(100)
            ->setImageUrl('x.jpg')
            ->setImageSmallUrl('xs.jpg');

        $u2 = (new User())
            ->setEmail('bob@example.test')
            ->setUsername('bob')
            ->setPassword('x')
            ->setRoles(['ROLE_USER'])
            ->setLevelPoints(0)
            ->setImageUrl(null)
            ->setImageSmallUrl(null);

        $this->em->persist($u1);
        $this->em->persist($u2);
        $this->em->flush();
        $this->em->clear();

        $users = $this->userRepository->createQueryBuilder('u')
            ->select('u.id, u.username')
            ->orderBy('u.id', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $this->u1Id = (int) $users[0]['id'];
        $this->u2Id = (int) $users[1]['id'];
    }

    public function testInvokeReturnsTransformedUsers(): void
    {
        $this->uploader
            ->method('getUserImagesUrl')
            ->willReturnCallback(static fn (int $userId, string $folder): string => "/u/{$userId}/");

        $this->userImageUrlCreator = new UserImageUrlCreator($this->uploader);
        $this->userResponseCreator = new UserResponseCreator($this->userImageUrlCreator, $this->levelCreator);

        $this->responder = new UsersResponder(
            $this->userRepository,
            $this->userImageUrlCreator,
            $this->userResponseCreator
        );

        $resultResponse = ($this->responder)();

        self::assertCount(2, $resultResponse);
        $resultResponse = array_values($resultResponse);

        // user #1
        self::assertSame('alice', $resultResponse[0]['username']);
        self::assertArrayHasKey('level', $resultResponse[0]);
        self::assertSame("/u/{$this->u1Id}/x.jpg", $resultResponse[0]['imageUrl']);
        self::assertSame("/u/{$this->u1Id}/xs.jpg", $resultResponse[0]['imageSmallUrl']);

        // user #2
        self::assertSame('bob', $resultResponse[1]['username']);
        self::assertArrayHasKey('level', $resultResponse[1]);
        self::assertSame(ImagesConstant::NO_IMAGE, $resultResponse[1]['imageUrl']);
        self::assertSame(ImagesConstant::NO_IMAGE, $resultResponse[1]['imageSmallUrl']);
    }

    protected function tearDown(): void
    {
        try {
            // Откатываем транзакцию — БД возвращается в состояние до setUp()
            if ($this->conn->isTransactionActive()) {
                $this->conn->rollBack();
            }
        } finally {
            if (isset($this->em)) {
                $this->em->close();
            }
            // Освобождаем ссылки для корректного завершения
            unset($this->responder, $this->userRepository, $this->conn, $this->em);
        }

        unset($this->responder, $this->userRepository, $this->conn, $this->em);
        parent::tearDown();
    }
}
