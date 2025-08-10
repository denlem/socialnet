<?php
declare(strict_types = 1);

namespace App\Responder\Private\Handler\Settings;

use App\Entity\User;
use App\Exception\ValidatorException;
use App\Validator\Constraint\SettingsConstraint;
use App\Validator\RequestValidator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class SettingsHandlerResponder
{
    public function __construct(
        private RequestValidator $requestValidator,
        private SettingsConstraint $settingsConstraint,
        private UserPasswordHasherInterface $userPasswordHasher,
        private EntityManagerInterface $em,
    ) {
    }

    /**
     * @throws ValidatorException
     */
    public function __invoke(
        array $data,
        User|UserInterface $user,
    ): array {
        $settingsDataConstraint = $this->settingsConstraint->createSettingsDataConstraint($user->getId());
        $this->requestValidator->validate($data, $settingsDataConstraint);

        $user->setUsername($data['username']);
        $user->setEmail($data['email']);
        if (!empty($data['password'])
            && !empty($data['newPassword'])
            && $this->userPasswordHasher->isPasswordValid($user, $data['password'])
        ) {
            $user->setPassword($this->userPasswordHasher->hashPassword($user, $data['newPassword']));
        }
        $this->em->flush();

        return ['success' => true];
    }
}
