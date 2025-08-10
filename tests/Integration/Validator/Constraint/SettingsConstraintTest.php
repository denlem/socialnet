<?php
declare(strict_types = 1);

namespace App\Tests\Integration\Validator\Constraint;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Validator\Constraint\SettingsConstraint;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\ConstraintViolation;

final class SettingsConstraintTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Connection $conn;
    private UserRepository $userRepository;
    private ValidatorInterface $validator;
    private SettingsConstraint $settingsConstraint;
    private User $user1;
    private User $user2;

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
        $this->validator = $container->get(ValidatorInterface::class);
        $this->settingsConstraint = $container->get(SettingsConstraint::class);

        // Создаем двух пользователей для проверки уникальности
        $this->user1 = (new User())
            ->setEmail('duplicate1@example.test')
            ->setUsername('duplicate1')
            ->setPassword('pass1')
            ->setRoles(['ROLE_USER']);

        $this->user2 = (new User())
            ->setEmail('duplicate2@example.test')
            ->setUsername('duplicate2')
            ->setPassword('pass2')
            ->setRoles(['ROLE_USER']);

        $this->em->persist($this->user1);
        $this->em->persist($this->user2);
        $this->em->flush();
    }

    public function testValidDataPassesValidation(): void
    {
        // Данные, идентичные текущим данным user1 (не должны вызывать ошибок)
        $data = [
            'username' => $this->user1->getUsername(),
            'email' => $this->user1->getEmail(),
        ];
        $constraint = $this->settingsConstraint->createSettingsDataConstraint($this->user1->getId());
        $violations = $this->validator->validate($data, $constraint);
        self::assertCount(0, $violations, 'Valid data should produce no violations');
    }

    public function testInvalidUsernamePattern(): void
    {
        // username содержит запрещенные символы (например, '!')
        $data = [
            'username' => 'user!name',
            'email' => 'valid@example.test',
        ];
        $constraint = $this->settingsConstraint->createSettingsDataConstraint($this->user1->getId());
        $violations = $this->validator->validate($data, $constraint);
        self::assertGreaterThan(0, $violations->count());
        /** @var ConstraintViolation $violation */
        $violation = $violations[0];
        self::assertStringContainsString('значение', $violation->getMessage());
        self::assertStringContainsString('должно содержать буквы или цифры', $violation->getMessage());
    }

    public function testInvalidEmailFormat(): void
    {
        // Неверный формат email
        $data = [
            'username' => 'validusername',
            'email' => 'invalid-email',
        ];
        $constraint = $this->settingsConstraint->createSettingsDataConstraint($this->user1->getId());
        $violations = $this->validator->validate($data, $constraint);
        self::assertGreaterThan(0, $violations->count());
        $messages = array_map(static fn(ConstraintViolation $v) => $v->getMessage(), iterator_to_array($violations));
        // Ожидаем сообщение о некорректном email
        $found = false;
        foreach ($messages as $message) {
            if (str_contains($message, 'не является имейлом')) {
                $found = true;
                break;
            }
        }
        self::assertTrue($found, 'Validation should report invalid email format');
    }

    public function testUsernameNotUniqueViolation(): void
    {
        // Пытаемся установить username, уже занятый другим пользователем
        $data = [
            'username' => $this->user2->getUsername(),
            'email' => 'unique@example.test',
        ];
        $constraint = $this->settingsConstraint->createSettingsDataConstraint($this->user1->getId());
        $violations = $this->validator->validate($data, $constraint);
        self::assertGreaterThan(0, $violations->count());
        $messages = array_map(static fn(ConstraintViolation $v) => $v->getMessage(), iterator_to_array($violations));
        self::assertContains(
            sprintf('Такой никнейм "%s" уже есть в базе данных!', $this->user2->getUsername()),
            $messages
        );
    }

    public function testEmailNotUniqueViolation(): void
    {
        // Пытаемся установить email, уже занятый другим пользователем
        $data = [
            'username' => 'uniqueusername',
            'email' => $this->user2->getEmail(),
        ];
        $constraint = $this->settingsConstraint->createSettingsDataConstraint($this->user1->getId());
        $violations = $this->validator->validate($data, $constraint);
        self::assertGreaterThan(0, $violations->count());
        $messages = array_map(static fn(ConstraintViolation $v) => $v->getMessage(), iterator_to_array($violations));
        self::assertContains(
            sprintf('Такой никнейм "%s" уже есть в базе данных!', $this->user2->getEmail()),
            $messages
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
                $this->validator,
                $this->settingsConstraint,
                $this->userRepository,
                $this->user1,
                $this->user2
            );
        }
        parent::tearDown();
    }
}
