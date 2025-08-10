<?php
declare(strict_types = 1);

namespace App\Service\Image\UserImageUploader;

use App\Constants\ImagesConstant;
use App\Entity\GoalPost;
use App\Entity\GoalPostGallery;
use App\Exception\GoalImageUploaderException;
use App\Exception\GoalPostImageUploaderException;
use App\Exception\ImageUploaderException;
use App\Service\Image\ImagickImageResizer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

class GoalPostImageUploader implements ImageUploaderInterface
{
    private ?int     $userId = null;

    private GoalPost $goalPost;

    public function __construct(
        readonly private ImagickImageResizer $imagickImageResizer,
        readonly private BaseImageUploader $baseImageUploader,
        readonly private EntityManagerInterface $em,
        readonly private LoggerInterface $logger,
    ) {
    }

    public function setUserId(?int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function setGoalPost(GoalPost $goalPost): self
    {
        $this->goalPost = $goalPost;

        return $this;
    }

    /**
     * @throws ImageUploaderException
     */
    public function uploadImage(UploadedFile $imageFile): array
    {
        $this->baseImageUploader->validateImageUploaded($imageFile);
//        $extension = strtolower(pathinfo($imageFile->getClientOriginalName(), PATHINFO_EXTENSION));

        $extension          = strtolower($imageFile->getClientOriginalExtension());
        $nameFileWithoutExt = str_replace('.', '5', uniqid('', true));
        $fileName           = \sprintf(
            '%s.%s',
            $nameFileWithoutExt,
            $extension
        );

        // TODO:
        //  1. Нужно правильно определять путь к изображению. Он состоит из userId<Path>/goalPosts/goalPostId<Path>/
        //  2. Далее при загрузке изображений нужно (часть логики взять из этапов цели)
        //     - удалять удаленные на фронтенде изображения (не пришли id-шки изображений коллекции)
        //     - и добавлять новые изображения (те что пиршли без id-шек)
        //     - также обновлять порядок(сортировку) изображений, которую выставил пользователь

        $uploadDir = $this->baseImageUploader->getGoalPostImageGalleryFolderFull($this->goalPost->getId(), $this->userId);

        $uploadFile         = $uploadDir . '/' . $fileName;
        $savedResizedImages = [];

        try {
            $imageFile->move(
                $uploadDir,
                $fileName
            );
            $resizedImage      = $this->imagickImageResizer->resize(
                $uploadFile,
                ImagesConstant::GOAL_POST_IMAGE_WIDTH,
                ImagesConstant::GOAL_POST_IMAGE_HEIGHT
            );
            $resizedImageMid   = $this->imagickImageResizer->resize(
                $uploadFile,
                ImagesConstant::GOAL_POST_IMAGE_WIDTH_MID,
                ImagesConstant::GOAL_POST_IMAGE_HEIGHT_MID
            );
            $resizedImageSmall = $this->imagickImageResizer->resize(
                $uploadFile,
                ImagesConstant::GOAL_POST_IMAGE_WIDTH_SMALL,
                ImagesConstant::GOAL_POST_IMAGE_HEIGHT_SMALL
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
            $savedResizedImages['clientOriginalName'] = $imageFile->getClientOriginalName();
        } catch (FileException $exception) {
            $this->logger->error($exception->getMessage(), ['errorType' => 'FileException']);
            $savedResizedImages = [];
//            throw new GoalPostImageUploaderException('Ошибка сохранении изображения цели пользователя');
        } catch (\Throwable $exception) {
            $this->logger->error($exception->getMessage(), ['errorType' => 'Undefined error']);
            $savedResizedImages = [];
//            throw new GoalPostImageUploaderException('Ошибка загрузки изображения цели пользователя');
        } finally {
            unlink($uploadFile);
        }
        //        $this->updateImageInfo($savedResizedImages); // Это обновление не подходит для коллекций

        $this->updateImageInfo($savedResizedImages);

        return $savedResizedImages;
    }

    public function updateImageInfo(array $savedResizedImages): void
    {
        if (empty($savedResizedImages)) {
            return;
        }
        if (!empty($savedResizedImages['resizedImage'])) {
            $fileImageNameParts = explode('/', $savedResizedImages['resizedImage']);
            $resizedImage       = $fileImageNameParts[\count($fileImageNameParts) - 1];
        }
        if (!empty($savedResizedImages['resizedImageMid'])) {
            $fileImageNameParts = explode('/', $savedResizedImages['resizedImageMid']);
            $resizedImageMid    = $fileImageNameParts[\count($fileImageNameParts) - 1];
        }
        if (!empty($savedResizedImages['resizedImageSmall'])) {
            $fileImageNameParts = explode('/', $savedResizedImages['resizedImageSmall']);
            $resizedImageSmall  = $fileImageNameParts[\count($fileImageNameParts) - 1];
        }
        $goalPostGalleruImageItem = new GoalPostGallery(
            $this->goalPost,
            1,
            $savedResizedImages['clientOriginalName'] ?? null,
            $resizedImage ?? null,
            $resizedImageMid ?? null,
            $resizedImageSmall ?? null,
        );

        $this->goalPost->addGalleryImage($goalPostGalleruImageItem);

        $this->em->flush();
    }
}
