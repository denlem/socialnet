<?php
declare(strict_types=1);

namespace App\Service\Image\UserImageUploader;

use App\Constants\ImagesConstant;
use App\Entity\User;
use App\Exception\ImageUploaderException;
use App\Exception\ProfileImageUploaderException;
use App\Service\Image\ImagickImageResizer;
use Doctrine\ORM\EntityManagerInterface;
use phpDocumentor\Reflection\Types\Integer;
use Symfony\Component\HttpKernel\KernelInterface;

class ProfileImageUploader implements ImageUploaderInterface
{
    private ?int $userId = null;
    private User $user;

    public function __construct(
        readonly private ImagickImageResizer    $imagickImageResizer,
        readonly private BaseImageUploader      $baseImageUploader,
        readonly private EntityManagerInterface $em,
    )
    {
    }

    public function setUserId(?int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;

        return $this;
    }

    /**
     * @throws ImageUploaderException
     * @throws ProfileImageUploaderException
     */
    public function uploadImage(array $imageFile): array
    {
        $this->baseImageUploader->validateImage($imageFile);
        $extension = strtolower(pathinfo($imageFile['name'], PATHINFO_EXTENSION));
        $nameFileWithoutExt = str_replace('.', '5', uniqid('', true));
        $fileName = \sprintf(
            '%s.%s',
            $nameFileWithoutExt,
            $extension
        );
        $uploadDir = $this->baseImageUploader->getUserImageFolder(
            $this->userId,
            ImagesConstant::USER_PROFILE_IMAGE_FOLDER
        );
        $uploadFile = $uploadDir . '/' . $fileName;
        $savedResizedImages = [];
        try {
            if (move_uploaded_file($imageFile['tmp_name'], $uploadFile)) {
                $resizedImage = $this->imagickImageResizer->resize(
                    $uploadFile,
                    ImagesConstant::USER_PROFILE_WIDTH,
                    ImagesConstant::USER_PROFILE_HEIGHT
                );
                $resizedImageSmall = $this->imagickImageResizer->resize(
                    $uploadFile,
                    ImagesConstant::USER_PROFILE_WIDTH_SMALL,
                    ImagesConstant::USER_PROFILE_HEIGHT_SMALL
                );
                if ($resizedImage !== null) {
                    $savedResizedImages['resizedImage'] = $resizedImage;
                }
                if ($resizedImageSmall !== null) {
                    $savedResizedImages['resizedImageSmall'] = $resizedImageSmall;
                }
            }
        } catch (\Throwable $exception) {
            throw new ProfileImageUploaderException('Ошибка загрузки изображения профиля пользователя');
        } finally {
            unlink($uploadFile);
        }

        $this->updateImageInfo($savedResizedImages);

        return $savedResizedImages;
    }

    public function updateImageInfo(array $savedResizedImages): void
    {
        if (!empty($savedResizedImages)) {
            $uploadDir = $this->baseImageUploader->getUserImageFolder(
                $this->user->getId(),
                ImagesConstant::USER_PROFILE_IMAGE_FOLDER
            );

            if (!empty($savedResizedImages['resizedImage'])) {
                if (!empty($this->user->getImageUrl()) && \file_exists($uploadDir . '/' . $this->user->getImageUrl())) {
                    unlink($uploadDir . '/' . $this->user->getImageUrl());
                }
                $fileImageNameParts = explode('/', $savedResizedImages['resizedImage']);
                $this->user->setImageUrl($fileImageNameParts[\count($fileImageNameParts) - 1]);
            }
            if (!empty($savedResizedImages['resizedImageSmall'])) {
                if (!empty($this->user->getImageSmallUrl()) && \file_exists($uploadDir . '/' . $this->user->getImageSmallUrl())) {
                    unlink($uploadDir . '/' . $this->user->getImageSmallUrl());
                }
                $fileImageNameParts = explode('/', $savedResizedImages['resizedImageSmall']);
                $this->user->setImageSmallUrl($fileImageNameParts[\count($fileImageNameParts) - 1]);
            }

            $this->em->flush();
        }
    }
}
