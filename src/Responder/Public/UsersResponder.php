<?php
declare(strict_types = 1);

namespace App\Responder\Public;

use App\Repository\UserRepository;
use App\Service\ResponseDataCreator\UserImageUrlCreator;
use App\Service\ResponseDataCreator\UserResponseCreator;

class UsersResponder
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserImageUrlCreator $userImageUrlCreator,
        private readonly UserResponseCreator $userResponseCreator,
    ) {
    }

    public function __invoke(): array
    {
        $users = $this->userRepository->getBestUsers();
        foreach ($users as &$user) {
            $user = $this->userResponseCreator->getUserBaseDataByUserArray($user);
            //            $userImagesData        = $this->userImageUrlCreator->getUserImages(
            //                [
            //                    'id'            => $user['id'],
            //                    'imageSmallUrl' => $user['imageSmallUrl'],
            //                ]
            //            );
            //            $user['imageSmallUrl'] = $userImagesData['imageSmallUrl'];
        }

        return $users ?? [];
    }
}