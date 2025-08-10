<?php
declare(strict_types = 1);

namespace App\Responder\Private\Handler\Settings;

use App\Constants\ImagesConstant;
use App\Entity\User;
use App\Exception\ImageUploaderException;
use App\Service\Image\UserImageUploader\BaseImageUploader;
use App\Service\Image\UserImageUploader\UserImageUploaderFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UploadUserPhotoResponder
{
    public function __construct(
        readonly private UserImageUploaderFactory $imageUploaderFactory,
    ) {
    }

    /**
     * @throws ImageUploaderException
     */
    public function __invoke(
        User|UserInterface $user,
    ): array {
        $imageUploader      = $this->imageUploaderFactory->getImageUploader(
            ImagesConstant::PROFILE_IMAGE_UPLOAD_TYPE,
            $user->getId()
        );
        $imageUploader->setUser($user);
        $savedResizedImages = $imageUploader->uploadImage($_FILES['photo']);

        return ['success' => true];
    }
}
