<?php
declare(strict_types = 1);

namespace App\Tests\Integration\Controller\Private\Handler\Settings;

use App\Controller\Private\Handler\Settings\SettingsHandler;
use App\Responder\Private\Handler\Settings\SettingsHandlerResponder;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SettingsHandlerTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Connection $conn;
    private UserRepository $userRepository;
    private SettingsHandlerResponder $responder;
    private UserPasswordHasherInterface $passwordHasher;
    private User $user1;
    private User $user2;
    private SettingsHandler $settingsHandler;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $container = self::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->conn = $this->em->getConnection();
        // Начинаем транзакцию, чтобы изолировать изменения БД для этого теста
        $this->conn->beginTransaction();

        /** @var UserRepository $userRepo */
        $userRepo = $container->get(UserRepository::class);
        $this->userRepository = $userRepo;
        $this->passwordHasher = $container->get(UserPasswordHasherInterface::class);

        // Create two test users in database
        $this->user1 = (new User())
            ->setEmail('user1@example.test')
            ->setUsername('user1')
            ->setPassword(
                $this->passwordHasher->hashPassword(new User(), 'oldpassword')
            )
            ->setRoles(['ROLE_USER']);

        $this->user2 = (new User())
            ->setEmail('user2@example.test')
            ->setUsername('user2')
            ->setPassword(
                $this->passwordHasher->hashPassword(new User(), 'irrelevant')
            )
            ->setRoles(['ROLE_USER']);

        $this->em->persist($this->user1);
        $this->em->persist($this->user2);
        $this->em->flush();

        $this->responder = $container->get(SettingsHandlerResponder::class);
        $this->settingsHandler = new SettingsHandler();
    }

    public function testEmptyRequestReturnsServerError(): void
    {
        // Create a request with no content (empty JSON body)
        $request = Request::create('/private/settings/save', 'POST', content: '');
        $response = ($this->settingsHandler)($request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame(['error' => 'error'], $data);
    }

    public function testBlankUsernameAndEmailReturnsValidationErrors(): void
    {
        // JSON body с пустыми username и email
        $payload = [ 'username' => '', 'email' => '' ];
        $request = Request::create('/private/settings/save', 'POST', content: json_encode($payload));
        $response = ($this->settingsHandler)($request, $this->responder, $this->user1);

        // Должен вернуться HTTP 200 с сообщениями об ошибках валидации
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame('error', $data['error']);
        // Оба поля пустые, ожидаем две ошибки в сообщении
        self::assertStringContainsString('Пустое поле username', $data['message']);
        self::assertStringContainsString('Пустое поле email', $data['message']);
    }

    public function testInvalidEmailReturnsValidationError(): void
    {
        // JSON body с некорректным email
        $payload = [
            'username' => 'validuser',
            'email' => 'not-an-email'
        ];
        $request = Request::create('/private/settings/save', 'POST', content: json_encode($payload));
        $response = ($this->settingsHandler)($request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame('error', $data['error']);
        // Ожидаем сообщение о неправильном формате email
        self::assertStringContainsString('не является имейлом', $data['message']);
    }

    public function testUsernameAlreadyExistsReturnsValidationError(): void
    {
        // Пытаемся изменить username на уже существующий (username пользователя user2)
        $payload = [
            'username' => $this->user2->getUsername(), // 'user2'
            'email' => $this->user1->getEmail(),       // оставляем тот же email
        ];
        $request = Request::create('/private/settings/save', 'POST', content: json_encode($payload));
        $response = ($this->settingsHandler)($request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame('error', $data['error']);
        // Ожидаем сообщение об ошибке, что такой никнейм уже существует
        self::assertStringContainsString('никнейм', $data['message']);
        self::assertStringContainsString($this->user2->getUsername(), $data['message']);
    }

    public function testEmailAlreadyExistsReturnsValidationError(): void
    {
        // Пытаемся изменить email на уже существующий (email пользователя user2)
        $payload = [
            'username' => $this->user1->getUsername(), // оставляем тот же username
            'email' => $this->user2->getEmail(),       // email пользователя user2
        ];
        $request = Request::create('/private/settings/save', 'POST', content: json_encode($payload));
        $response = ($this->settingsHandler)($request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame('error', $data['error']);
        // Ожидаем сообщение об ошибке, что такой email уже существует
        self::assertStringContainsString('никнейм', $data['message']);
        self::assertStringContainsString($this->user2->getEmail(), $data['message']);
    }

    public function testSuccessfulUpdateWithoutPasswordChange(): void
    {
        // Валидные данные: меняем только username и email
        $newUsername = 'newusername';
        $newEmail = 'newemail@example.test';
        $payload = [
            'username' => $newUsername,
            'email' => $newEmail,
        ];
        $request = Request::create('/private/settings/save', 'POST', content: json_encode($payload));
        $response = ($this->settingsHandler)($request, $this->responder, $this->user1);

        // Ожидаем успешный ответ с кодом 201
        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame(['success' => true], $data);
        // Проверяем, что данные user1 обновились в базе данных
        $updatedUser = $this->userRepository->find($this->user1->getId());
        self::assertNotNull($updatedUser);
        self::assertSame($newUsername, $updatedUser->getUsername());
        self::assertSame($newEmail, $updatedUser->getEmail());
        // Пароль должен остаться прежним
        $originalPasswordHash = $this->user1->getPassword();
        self::assertSame($originalPasswordHash, $updatedUser->getPassword());
    }

    public function testSuccessfulUpdateWithPasswordChange(): void
    {
        // Валидные данные: в том числе изменение пароля
        $currentPassword = 'oldpassword';
        $newPassword = 'newsecurepass';
        $payload = [
            'username' => 'updateduser',
            'email' => 'updated@example.test',
            'password' => $currentPassword,
            'newPassword' => $newPassword,
        ];
        $request = Request::create('/private/settings/save', 'POST', content: json_encode($payload));
        $response = ($this->settingsHandler)($request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame(['success' => true], $data);
        // Проверяем, что данные пользователя обновились
        $updatedUser = $this->userRepository->find($this->user1->getId());
        self::assertSame('updateduser', $updatedUser->getUsername());
        self::assertSame('updated@example.test', $updatedUser->getEmail());
        // Пароль должен обновиться на новый (проверяем валидность нового пароля)
        self::assertTrue(
            $this->passwordHasher->isPasswordValid($updatedUser, $newPassword)
        );
        self::assertFalse(
            $this->passwordHasher->isPasswordValid($updatedUser, $currentPassword)
        );
    }

    public function testPasswordNotChangedWhenCurrentPasswordInvalid(): void
    {
        // Пытаемся изменить пароль с некорректным текущим паролем
        $originalUsername = $this->user1->getUsername();
        $originalEmail = $this->user1->getEmail();
        $payload = [
            'username' => 'anothername',
            'email' => 'another@example.test',
            'password' => 'wrongpassword',
            'newPassword' => 'newpass123',
        ];
        $request = Request::create('/private/settings/save', 'POST', content: json_encode($payload));
        $response = ($this->settingsHandler)($request, $this->responder, $this->user1);

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        self::assertSame(['success' => true], $data);
        // Проверяем, что username и email обновились несмотря на неправильный пароль
        $updatedUser = $this->userRepository->find($this->user1->getId());
        self::assertSame('anothername', $updatedUser->getUsername());
        self::assertSame('another@example.test', $updatedUser->getEmail());
        // Пароль должен остаться неизменным, так как текущий пароль указан неправильно
        self::assertTrue(
            $this->passwordHasher->isPasswordValid($updatedUser, 'oldpassword')
        );
        self::assertFalse(
            $this->passwordHasher->isPasswordValid($updatedUser, 'newpass123')
        );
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
                $this->passwordHasher,
                $this->userRepository,
                $this->user1,
                $this->user2,
                $this->settingsHandler
            );
        }
        parent::tearDown();
    }
}
