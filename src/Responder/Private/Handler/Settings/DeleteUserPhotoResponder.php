<?php
declare(strict_types = 1);

namespace App\Responder\Private\Handler\Settings;

use App\Constants\ImagesConstant;
use App\Entity\User;
use App\Service\Image\UserImageUploader\BaseImageUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class DeleteUserPhotoResponder
{
    public function __construct(
        readonly private EntityManagerInterface $em,
        readonly private BaseImageUploader $baseImageUploader,
    ) {
    }

    public function __invoke(
        User|UserInterface $user,
    ): array {

        $imageFile      = $user->getImageUrl();
        $imageSmallFile = $user->getImageSmallUrl();

        $uploadDir = $this->baseImageUploader->getUserImageFolder(
            $user->getId(),
            ImagesConstant::USER_PROFILE_IMAGE_FOLDER
        );

        if ($imageFile !== null && file_exists($uploadDir . '/' . $imageFile)) {
            $user->setImageUrl(null);
            unlink($uploadDir . '/' . $imageFile);
            $this->em->flush();
        }

        if ($imageSmallFile !== null && file_exists($uploadDir . '/' . $imageSmallFile)) {
            $user->setImageSmallUrl(null);
            unlink($uploadDir . '/' . $imageSmallFile);
            $this->em->flush();
        }

        //        $imageUploader      = $this->imageUploaderFactory->getImageUploader(
        //            ImagesConstant::PROFILE_IMAGE_UPLOAD_TYPE
        //        );
        //        $savedResizedImages = $imageUploader->uploadImage($_FILES['photo']);
        //
        //        if (!empty($savedResizedImages)) {
        //            if (!empty($savedResizedImages['resizedImage'])) {
        //                if ($user->getImageUrl() !== null && \file_exists($user->getImageUrl())) {
        //                    unlink($user->getImageUrl());
        //                }
        //                $fileImageNameParts = explode('/', $savedResizedImages['resizedImage']);
        //                $user->setImageUrl($fileImageNameParts[\count($fileImageNameParts) - 1]);
        //            }
        //            if (!empty($savedResizedImages['resizedImageSmall'])) {
        //                if ($user->getImageSmallUrl() !== null && \file_exists($user->getImageSmallUrl())) {
        //                    unlink($user->getImageSmallUrl());
        //                }
        //                $fileImageNameParts = explode('/', $savedResizedImages['resizedImageSmall']);
        //                $user->setImageSmallUrl($fileImageNameParts[\count($fileImageNameParts) - 1]);
        //            }
        //
        //            $this->em->flush();
        //        }

        return ['success' => true];
    }
}
