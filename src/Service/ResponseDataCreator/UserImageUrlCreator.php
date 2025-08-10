<?php
declare(strict_types = 1);

namespace App\Service\ResponseDataCreator;

use App\Constants\ImagesConstant;
use App\Entity\User;
use App\Service\Image\UserImageUploader\BaseImageUploader;

class UserImageUrlCreator
{
    public function __construct(private BaseImageUploader $baseImageUploader)
    {
    }

    public function getUserImagesFromUserObject(User $user): array
    {
        return $this->defineUserImagesUrls(
            [
                'id'            => $user->getId(),
                'imageUrl'      => $user->getImageUrl(),
                'imageSmallUrl' => $user->getImageSmallUrl(),
            ]
        );
    }

    public function getUserImages($userData): array
    {
        if (empty($userData)) {
            return [
                'imageUrl'      => ImagesConstant::NO_IMAGE,
                'imageSmallUrl' => ImagesConstant::NO_IMAGE,
            ];
        }

        return $this->defineUserImagesUrls($userData);

        //        $uploadDir = $this->baseImageUploader->getUserImagesUrl(
        //            $userData['id'],
        //            ImagesConstant::USER_PROFILE_IMAGE_FOLDER
        //        );
        //
        //        $userImageData['imageUrl']      = (!empty($userData['imageUrl']))
        //            ? $uploadDir . $userData['imageUrl']
        //            : ImagesConstant::NO_IMAGE;
        //        $userImageData['imageSmallUrl'] = (!empty($userData['imageSmallUrl']))
        //            ? $uploadDir . $userData['imageSmallUrl']
        //            : ImagesConstant::NO_IMAGE;
        //
        //        return $userImageData;
    }

    private function defineUserImagesUrls(array $userData): array
    {
        $uploadDir = $this->baseImageUploader->getUserImagesUrl(
            $userData['id'],
            ImagesConstant::USER_PROFILE_IMAGE_FOLDER
        );

        $userImageData['imageUrl']      = (!empty($userData['imageUrl']))
            ? $uploadDir . $userData['imageUrl']
            : ImagesConstant::NO_IMAGE;
        $userImageData['imageSmallUrl'] = (!empty($userData['imageSmallUrl']))
            ? $uploadDir . $userData['imageSmallUrl']
            : ImagesConstant::NO_IMAGE;

        return $userImageData;
    }
}