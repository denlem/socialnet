<?php
declare(strict_types = 1);

namespace App\Service\ResponseDataCreator;

use App\Constants\CalendarConstant;
use App\Constants\ImagesConstant;
use App\Repository\GoalPostCommentRepository;
use App\Repository\GoalPostGalleryRepository;
use App\Repository\UserRepository;
use App\Service\Image\UserImageUploader\BaseImageUploader;

class GoalPostsDataCreator
{
    public function __construct(
        private readonly GoalPostGalleryRepository $goalPostGalleryRepository,
        private readonly GoalPostCommentRepository $goalPostCommentRepository,
        private readonly BaseImageUploader $baseImageUploader,
        private readonly UserRepository $userRepository,
        private readonly UserImageUrlCreator $userImageUrlCreator,
        private readonly UserResponseCreator $userResponseCreator,
    ) {
    }

    public function createGoalPostsData(array $goalPosts, array $params = []): array
    {
        if (empty($goalPosts)) {
            return [];
        }

        $goalPostsIds       = array_column($goalPosts, 'id');
        $goalPostsComments  = $this->goalPostCommentRepository->getGoalPostsCommentsByGoalPostsIds($goalPostsIds);
        $goalPostsGalleries = $this->goalPostGalleryRepository->getGoalPostsGalleriesByGoalPostsIds($goalPostsIds);

        if (!empty($goalPostsComments)) {
            $goalPostCommentUsersIds = [];
            foreach ($goalPostsComments as $goalPostIdStack) {
                foreach ($goalPostIdStack as $goalPostComment) {
                    $goalPostCommentUsersIds[] = $goalPostComment['userId'];
                    if (!empty($goalPostComment['parenUserId'])) {
                        $goalPostCommentUsersIds[] = $goalPostComment['parenUserId'];
                    }
                }
            }
            $goalPostCommentUsersIds = array_unique($goalPostCommentUsersIds);
            $goalPostsCommentsUsers  = $this->userRepository->getUsersByIds($goalPostCommentUsersIds);
            foreach ($goalPostsComments as &$goalPostCommentsStack) {
                foreach ($goalPostCommentsStack as $key => $goalPostComment) {
                    $goalPostCommentsStack[$key]['content'] = str_replace(["\r\n", "\r", "\n"], '<br>', $goalPostComment['content']);
                    if (!empty($goalPostsCommentsUsers[$goalPostComment['userId']])) {
                        $userImagesData = $this->userImageUrlCreator->getUserImages(
                            $goalPostsCommentsUsers[$goalPostComment['userId']]
                        );

                        $goalPostCommentsStack[$key]['user']                  = $goalPostsCommentsUsers[$goalPostComment['userId']];
                        $goalPostCommentsStack[$key]['user']['imageUrl']      = $userImagesData['imageUrl'];
                        $goalPostCommentsStack[$key]['user']['imageSmallUrl'] = $userImagesData['imageSmallUrl'];
                    }
                    $goalPostCommentsStack[$key]['parentUsername'] = (!empty($goalPostsCommentsUsers[$goalPostComment['parentUserId']]))
                        ? $goalPostsCommentsUsers[$goalPostComment['parentUserId']]['username']
                        : null;
                    $goalPostCommentsStack[$key]['createdAt']      = $goalPostCommentsStack[$key]['createdAt']->format('d')
                        . ' '
                        . CalendarConstant::MONTH_NAMES_BY[(int) $goalPostCommentsStack[$key]['createdAt']->format('m') - 1]
                        . ' '
                        . $goalPostCommentsStack[$key]['createdAt']->format('Y')
                        . ' в '
                        . $goalPostCommentsStack[$key]['createdAt']->format('H:i');
                }
            }
        }

        $userDirsByUserId = [];
        foreach ($goalPosts as &$goalPost) {
            $goalPost['gallery']  = [];
            $goalPost['comments'] = [];

            if (!array_key_exists($goalPost['userId'], $userDirsByUserId)) {
                $userDirsByUserId[$goalPost['userId']] = $this->baseImageUploader->getUserImagesUrl(
                    $goalPost['userId'],
                    ImagesConstant::USER_GOAL_POSTS_IMAGE_FOLDER
                );
            }
            $userDir = $userDirsByUserId[$goalPost['userId']];

            $goalPost['galleryUrl'] = $this->baseImageUploader->getGoalPostImageUrl(
                $goalPost['id'],
                $userDir
            );
            if (array_key_exists($goalPost['id'], $goalPostsGalleries)) {
                $goalPost['gallery'] = $goalPostsGalleries[$goalPost['id']];
            }
            if (array_key_exists($goalPost['id'], $goalPostsComments)) {
                $countGoalPostComment = count($goalPostsComments[$goalPost['id']]);
                if ($countGoalPostComment > 3) {
                    $goalPost['isCommentsLoadLink'] = true;
                    $goalPost['restCommentsCount']  = $countGoalPostComment - 3;
                    for ($i = 0; $i < $countGoalPostComment - 3; $i++) {
                        $goalPostsComments[$goalPost['id']][$i]['displayNone'] = true;
                    }
                }
                $goalPost['comments'] = $goalPostsComments[$goalPost['id']];
            }

            $goalPost['user']       = $this->userResponseCreator->getUserBaseDataByUserArray(
                [
                    'id'            => $goalPost['userId'],
                    'username'      => $goalPost['username'],
                    'imageUrl'      => $goalPost['imageUrl'],
                    'imageSmallUrl' => $goalPost['imageSmallUrl'],
                ]
            );
            $goalPost['user']['id'] = $goalPost['userId'];
            unset($goalPost['userId'], $goalPost['username'], $goalPost['imageUrl'], $goalPost['imageSmallUrl']);

            $goalPost['createdAt'] = $goalPost['createdAt']->format('d')
                . ' '
                . CalendarConstant::MONTH_NAMES_BY[(int) $goalPost['createdAt']->format('m') - 1]
                . ' '
                . $goalPost['createdAt']->format('Y')
                . ' в '
                . $goalPost['createdAt']->format('H:i');
        }

        return $goalPosts;
    }
}

