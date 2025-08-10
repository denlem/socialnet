<?php
declare(strict_types = 1);

namespace App\Service\Image\UserImageUploader;

use App\Constants\ImagesConstant;
use App\Exception\ImageUploaderException;

class UserImageUploaderFactory
{
    public function __construct(
        readonly private ProfileImageUploader $profileImageUploader,
        readonly private GoalImageUploader $goalImageUploader,
        readonly private GoalPostImageUploader $goalPostImageUploader
    ) {
    }

    /**
     * @throws ImageUploaderException
     */
    public function getImageUploader(int $uploadType, int $userId): ImageUploaderInterface
    {
        return match ($uploadType) {
            ImagesConstant::PROFILE_IMAGE_UPLOAD_TYPE => $this->profileImageUploader->setUserId($userId),
            ImagesConstant::GOAL_IMAGE_UPLOAD_TYPE => $this->goalImageUploader->setUserId($userId),
            ImagesConstant::GOAL_POST_IMAGE_UPLOAD_TYPE => $this->goalPostImageUploader->setUserId($userId),
            default => throw new ImageUploaderException('Не найден ImageUploader'),
        };

//        switch ($uploadType) {
//            case ImagesConstant::PROFILE_IMAGE_UPLOAD_TYPE:
//                return $this->profileImageUploader;
//            case ImagesConstant::GOAL_IMAGE_UPLOAD_TYPE:
//                return $this->goalImageUploader;
//            case ImagesConstant::GOAL_POST_IMAGE_UPLOAD_TYPE:
//                return $this->goalPostImageUploader;
//            default:
//                throw new ImageUploaderException('Не найден ImageUploader');
//        }
    }
}
