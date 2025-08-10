<?php
declare(strict_types = 1);

namespace App\Service\ResponseDataCreator;

use App\Entity\User;

class UserResponseCreator
{
    public function __construct(
        private readonly UserImageUrlCreator $userImageUrlCreator,
        private readonly LevelCreator $levelCreator,
    ) {
    }

    public function getUserBaseData(User $user): array
    {
        $userImagesData = $this->userImageUrlCreator->getUserImagesFromUserObject($user);

        return [
            'id'            => $user->getId(),
            'username'      => $user->getUsername(),
            'level'         => $this->levelCreator->createLevelData($user->getLevelPoints()),
            'imageUrl'      => $userImagesData['imageUrl'],
            'imageSmallUrl' => $userImagesData['imageSmallUrl'],
        ];
    }

    public function getUserBaseDataByUserArray(array $user): array
    {
        $userImagesData = $this->userImageUrlCreator->getUserImages($user);

        return [
            'id'            => $user['id'] ?? null,
            'username'      => $user['username'],
            'level'         => $this->levelCreator->createLevelData($user['levelPoints'] ?? 0),
            'imageUrl'      => $userImagesData['imageUrl'],
            'imageSmallUrl' => $userImagesData['imageSmallUrl'],
        ];
    }
}