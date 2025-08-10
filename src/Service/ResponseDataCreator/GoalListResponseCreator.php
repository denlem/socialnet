<?php
declare(strict_types = 1);

namespace App\Service\ResponseDataCreator;

use App\Constants\CalendarConstant;
use App\Constants\ImagesConstant;
use App\Constants\Separators;
use App\Repository\GoalFavoriteRepository;
use App\Repository\GoalPostCommentRepository;
use App\Repository\GoalPostRepository;
use App\Repository\GoalStageRepository;
use App\Service\Image\UserImageUploader\BaseImageUploader;

class GoalListResponseCreator
{
    public function __construct(
        private readonly BaseImageUploader $baseImageUploader,
        private readonly GoalPostRepository $goalPostRepository,
        private readonly GoalPostCommentRepository $goalPostCommentRepository,
        private readonly GoalFavoriteRepository $goalFavoriteRepository,
    ) {
    }

    public function getGoals(array $goals): array
    {
        if (empty($goals)) {
            return [];
        }

        foreach ($goals as $goal) {
            $uploadDir = $this->baseImageUploader->getUserImagesUrl(
                $goal['userId'],
                ImagesConstant::USER_GOALS_IMAGE_FOLDER
            );

            $goal['imageSmallUrl'] = (!empty($goal['imageSmallUrl']))
                ? $uploadDir . $goal['imageSmallUrl']
                : ImagesConstant::NO_IMAGE;

            $createdAt = $goal['createdAt']->format('d')
                . ' '
                . CalendarConstant::MONTH_NAMES_BY[(int) $goal['createdAt']->format('m') - 1]
                . ' '
                . $goal['createdAt']->format('Y');

            //            $userImagesData = $this->userImageUrlCreator->getUserImages(
            //                $goalPostsCommentsUsers[$goalPostComment['userId']]
            //            );

            $description = strip_tags($goal['description']);
            $description = mb_substr($description, 0, 200) . '…';

            $goalsResult[] = [
                'id'            => $goal['id'],
                'title'         => $goal['title'],
                'description'   => $description,
                'createdAt'     => $createdAt,
                'updatedAt'     => $goal['updatedAt'],
                'type'          => $goal['type'],
                'whoCanSee'     => $goal['whoCanSee'],
                'status'        => $goal['status'],
                'userId'        => $goal['userId'],
                'username'      => $goal['username'],
                'groupId'       => $goal['groupId'],
                'groupName'     => $goal['groupName'],
                'imageSmallUrl' => $goal['imageSmallUrl'],
                'likesCount'    => $goal['likesCount'],
                'isTeamGoal'    => $goal['isTeamGoal'],
            ];
        }

        $goalsIds = array_column($goalsResult, 'id');

        $goalPostsQuantitiesByIds             = $this->goalPostRepository->getGoalPostsQuantitiesByIds($goalsIds);
        $goalPostCommentsQuantitiesByGoalsIds = $this->goalPostCommentRepository->getGoalPostsCommentQuantitiesByGoalsIds($goalsIds);
        $goalFavoritesQuantitiesByGoalsIds    = $this->goalFavoriteRepository->getGoalFavoritesQuantitiesByGoalsIds($goalsIds);

        foreach ($goalsResult as &$goalItem) {
            if (!empty($goalPostsQuantitiesByIds[$goalItem['id']])) {
                $goalItem['postsQuantity'] = $goalPostsQuantitiesByIds[$goalItem['id']];
            } else {
                $goalItem['postsQuantity'] = 0;
            }
            if (!empty($goalPostCommentsQuantitiesByGoalsIds[$goalItem['id']])) {
                $goalItem['postCommentsQuantity'] = $goalPostCommentsQuantitiesByGoalsIds[$goalItem['id']];
            } else {
                $goalItem['postCommentsQuantity'] = 0;
            }
            if (!empty($goalFavoritesQuantitiesByGoalsIds[$goalItem['id']])) {
                $goalItem['goalFavoriteQuantity'] = $goalFavoritesQuantitiesByGoalsIds[$goalItem['id']];
            } else {
                $goalItem['goalFavoriteQuantity'] = 0;
            }
        }

        return $goalsResult ?? [];
    }
}