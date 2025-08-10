<?php
declare(strict_types = 1);

namespace App\Responder\Private\Page;

use App\Constants\ImagesConstant;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\ResponseDataCreator\UserImageUrlCreator;
use Symfony\Component\Security\Core\User\UserInterface;

class SettingsResponder
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserImageUrlCreator $userImageUrlCreator,
    ) {
    }

    public function __invoke(User|UserInterface $user): array
    {
        $userSettings = $this->userRepository->getSettingsById($user->getId());
        if (empty($userSettings)) {
            return [];
        }

        $userImagesData                = $this->userImageUrlCreator->getUserImages($userSettings);
        $userSettings['imageUrl']      = $userImagesData['imageUrl'];
        $userSettings['imageSmallUrl'] = $userImagesData['imageSmallUrl'];

        return $userSettings ?? [];
    }
}
