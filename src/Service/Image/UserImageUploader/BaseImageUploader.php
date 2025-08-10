<?php
declare(strict_types = 1);

namespace App\Service\Image\UserImageUploader;

use App\Constants\ImagesConstant;
use App\Exception\ImageUploaderException;
use App\Exception\SettingsHandlerException;
use App\Service\Image\ImagickImageResizer;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\KernelInterface;

class BaseImageUploader
{
    private const int PERMISSIONS = 0755;

    public function __construct(
        readonly private KernelInterface $kernel,
    ) {
    }

    /**
     * @throws ImageUploaderException
     */
    public function validateImageUploaded(UploadedFile $image): void
    {
        if (!($image && $image->isValid())) {
            throw new ImageUploaderException(
                'Ошибка: Вероятно это не изображение.'
            );
        }
        if ($image->getError() !== UPLOAD_ERR_OK) {
            throw new ImageUploaderException(
                'Ошибка: Изображение не загружено.'
            );
        }
        if (!\in_array($image->getMimeType(), ImagesConstant::ALLOWD_IMAGE_TYPE, true)) {
            throw new ImageUploaderException(
                'Ошибка: Недопустимый формат файла. Разрешены только PNG, JPG, WEBP.'
            );
        }
        if ($image->getSize() > ImagesConstant::MAX_IMAGE_SIZE) {
            throw new ImageUploaderException(
                'Ошибка: Размер файла превышает 3 МБ.'
            );
        }
        [$width, $height] = getimagesize($image->getPathname());
        if ($width > ImagesConstant::MAX_IMAGE_WIDTH || $height > ImagesConstant::MAX_IMAGE_HEIGHT) {
            throw new ImageUploaderException(
                'Ошибка: Изображение превышает допустимые размеры ('
                . ImagesConstant::MAX_IMAGE_WIDTH . 'x'
                . ImagesConstant::MAX_IMAGE_HEIGHT . ' пикселей).'
            );
        }
    }

    /**
     * @throws ImageUploaderException
     */
    public function validateImage(array $image): void
    {
        if (!$_FILES['photo']) {
            throw new ImageUploaderException(
                'Ошибка: Вероятно это не изображение.'
            );
        }

        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            throw new ImageUploaderException(
                'Ошибка: Изображение не загружено.'
            );
        }

        $fileType = mime_content_type($image['tmp_name']);
        if (!\in_array($fileType, ImagesConstant::ALLOWD_IMAGE_TYPE, true)) {
            throw new ImageUploaderException(
                'Ошибка: Недопустимый формат файла. Разрешены только PNG, JPG, WEBP.'
            );
        }

        if ($image['size'] > ImagesConstant::MAX_IMAGE_SIZE) {
            throw new ImageUploaderException(
                'Ошибка: Размер файла превышает 3 МБ.'
            );
        }

        [$width, $height] = getimagesize($image['tmp_name']);
        if ($width > ImagesConstant::MAX_IMAGE_WIDTH || $height > ImagesConstant::MAX_IMAGE_HEIGHT) {
            throw new ImageUploaderException(
                'Ошибка: Изображение превышает допустимые размеры ('
                . ImagesConstant::MAX_IMAGE_WIDTH . 'x'
                . ImagesConstant::MAX_IMAGE_HEIGHT . ' пикселей).'
            );
        }
    }

    public function getUserImagesUrl(int $userId, string $sectionFolder): string
    {
        $userPath = $this->getSpecificFolderPathById($userId);

        return ImagesConstant::USER_IMAGE_URL_PATH . $userPath . '/' . $sectionFolder . '/';
    }

    public function getUserImageFolder(int $userId, string $sectionFolder): string
    {
        $projectRoot     = $this->kernel->getProjectDir();
        $userPath        = $this->getSpecificFolderPathById($userId);
        $userImageFolder = $projectRoot . ImagesConstant::USER_IMAGE_FOLDER . $userPath . '/' . $sectionFolder;
        if (!is_dir($userImageFolder)) {
            mkdir($userImageFolder, self::PERMISSIONS, true);
        }

        return $userImageFolder;
    }

    public function getGoalPostImageUrl(int $goalPostId, string $uploadDir): string
    {
        $goalPostPath = $this->getSpecificFolderPathById($goalPostId);

        return $uploadDir . $goalPostPath . '/';
    }

    public function getGoalPostImageFolder(int $goalPostId, string $uploadDir): string
    {
        $goalPostPath        = $this->getSpecificFolderPathById($goalPostId);
        $goalPostImageFolder = $uploadDir . '/' . $goalPostPath;
        if (!is_dir($goalPostImageFolder)) {
            mkdir($goalPostImageFolder, self::PERMISSIONS, true);
        }

        return $goalPostImageFolder;
    }

    public function getGoalPostImageGalleryFolderFull(int $goalPostId, int $userId): string
    {
        $uploadUserDir = $this->getUserImageFolder(
            $userId,
            ImagesConstant::USER_GOAL_POSTS_IMAGE_FOLDER
        );

        return $this->getGoalPostImageFolder(
            $goalPostId,
            $uploadUserDir
        );
    }

    public function getGoalPostImageGalleryUrlFull(int $goalPostId, int $userId): string
    {
        $uploadUserDir = $this->getUserImagesUrl(
            $userId,
            ImagesConstant::USER_GOAL_POSTS_IMAGE_FOLDER
        );

        return $this->getGoalPostImageUrl(
            $goalPostId,
            $uploadUserDir
        );
    }

    private function getSpecificFolderPathById(int $itemId): string
    {
        $digits = str_split((string) $itemId, 2);

        return implode('/', $digits);
    }
}
