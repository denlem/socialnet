<?php
declare(strict_types = 1);

namespace App\Service\Image\UserImageUploader;

use App\Constants\ImagesConstant;
use App\Entity\Goal;
use App\Exception\GoalImageUploaderException;
use App\Exception\ImageUploaderException;
use App\Service\Image\ImagickImageResizer;
use Doctrine\ORM\EntityManagerInterface;

class GoalImageUploader implements ImageUploaderInterface
{
    private ?int $userId = null;
    private Goal $goal;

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
    public function setGoal(Goal $goal): void
    {
        $this->goal = $goal;
    }

    /**
     * @throws ImageUploaderException
     * @throws GoalImageUploaderException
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
            ImagesConstant::USER_GOALS_IMAGE_FOLDER
        );
        $uploadFile = $uploadDir . '/' . $fileName;
        $savedResizedImages = [];
        try {
            if (move_uploaded_file($imageFile['tmp_name'], $uploadFile)) {
                $resizedImage = $this->imagickImageResizer->resize(
                    $uploadFile,
                    ImagesConstant::GOAL_IMAGE_WIDTH,
                    ImagesConstant::GOAL_IMAGE_HEIGHT
                );
                $resizedImageMid = $this->imagickImageResizer->resize(
                    $uploadFile,
                    ImagesConstant::GOAL_IMAGE_WIDTH_MID,
                    ImagesConstant::GOAL_IMAGE_HEIGHT_MID
                );
                $resizedImageSmall = $this->imagickImageResizer->resize(
                    $uploadFile,
                    ImagesConstant::GOAL_IMAGE_WIDTH_SMALL,
                    ImagesConstant::GOAL_IMAGE_HEIGHT_SMALL
                );
                if ($resizedImage !== null) {
                    $savedResizedImages['resizedImage'] = $resizedImage;
                }
                if ($resizedImageMid !== null) {
                    $savedResizedImages['resizedImageMid'] = $resizedImageMid;
                }
                if ($resizedImageSmall !== null) {
                    $savedResizedImages['resizedImageSmall'] = $resizedImageSmall;
                }
            }
        } catch (\Throwable $exception) {
            throw new GoalImageUploaderException('Ошибка загрузки изображения цели пользователя');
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
                $this->goal->getId(),
                ImagesConstant::USER_GOALS_IMAGE_FOLDER
            );

            if (!empty($savedResizedImages['resizedImage'])) {
                if (!empty($this->goal->getImageUrl()) && \file_exists($uploadDir . '/' . $this->goal->getImageUrl())) {
                    unlink($uploadDir . '/' . $this->goal->getImageUrl());
                }
                $fileImageNameParts = explode('/', $savedResizedImages['resizedImage']);
                $this->goal->setImageUrl($fileImageNameParts[\count($fileImageNameParts) - 1]);
            }
            if (!empty($savedResizedImages['resizedImageMid'])) {
                if (!empty($this->goal->getImageMidUrl()) && \file_exists($uploadDir . '/' . $this->goal->getImageMidUrl())) {
                    unlink($uploadDir . '/' . $this->goal->getImageMidUrl());
                }
                $fileImageNameParts = explode('/', $savedResizedImages['resizedImageMid']);
                $this->goal->setImageMidUrl($fileImageNameParts[\count($fileImageNameParts) - 1]);
            }
            if (!empty($savedResizedImages['resizedImageSmall'])) {
                if (!empty($this->goal->getImageSmallUrl()) && \file_exists($uploadDir . '/' . $this->goal->getImageSmallUrl())) {
                    unlink($uploadDir . '/' . $this->goal->getImageSmallUrl());
                }
                $fileImageNameParts = explode('/', $savedResizedImages['resizedImageSmall']);
                $this->goal->setImageSmallUrl($fileImageNameParts[\count($fileImageNameParts) - 1]);
            }

            $this->em->flush();
        }
    }
}
