<?php
declare(strict_types = 1);

namespace App\Service\ResponseDataCreator;

use App\Constants\CalendarConstant;
use App\Constants\ImagesConstant;
use App\Constants\Separators;
use App\Entity\Goal;
use App\Repository\GoalFavoriteRepository;
use App\Repository\GoalPostRepository;
use App\Repository\GoalStageRepository;
use App\Service\Image\UserImageUploader\BaseImageUploader;

class GoalResponseCreator
{
    public function __construct(
        private readonly BaseImageUploader $baseImageUploader,
        private readonly GoalStagesResponseCreator $goalStagesResponseCreator,
        private readonly GoalFavoriteRepository $goalFavoriteRepository,
        private readonly GoalPostRepository $goalPostRepository,
    ) {
    }

    public function getGoal(array $goal): array
    {
        $uploadDir = $this->baseImageUploader->getUserImagesUrl(
            $goal['userId'],
            ImagesConstant::USER_GOALS_IMAGE_FOLDER
        );

        $goal['imageUrl']      = (!empty($goal['imageUrl']))
            ? $uploadDir . $goal['imageUrl']
            : ImagesConstant::NO_IMAGE;
        $goal['imageMidUrl']   = (!empty($goal['imageMidUrl']))
            ? $uploadDir . $goal['imageMidUrl']
            : ImagesConstant::NO_IMAGE;
        $goal['imageSmallUrl'] = (!empty($goal['imageSmallUrl']))
            ? $uploadDir . $goal['imageSmallUrl']
            : ImagesConstant::NO_IMAGE;

        $goalStages = $this->goalStagesResponseCreator->createGoalStagesData($goal['id']);

        $progressPercentage = 0;
        if (!empty($goalStages)) {
            $stagesQuantiry     = 0;
            $doneStagesQuantiry = 0;
            foreach ($goalStages as $goalStage) {
                $stagesQuantiry++;
                if ($goalStage['isDone']) {
                    $doneStagesQuantiry++;
                }
            }
            if ($stagesQuantiry > 0) {
                $progressPercentage = round(($doneStagesQuantiry / $stagesQuantiry) * 100);
            }
            if ($progressPercentage > 100) {
                $progressPercentage = 100;
            }
        }

        $timePercentage = 0;
        if ($goal['endDatetime'] !== null) {
            $timePercentage = $this->progressPercent($goal['createdAt'], $goal['endDatetime']);
            if ($timePercentage > 100) {
                $timePercentage = 100;
            }
        }

        return [
            'id'                      => $goal['id'],
            'title'                   => $goal['title'],
            'description'             => $goal['description'],
            'createdAt'               => $goal['createdAt']->format('d')
                . ' '
                . CalendarConstant::MONTH_NAMES_BY[(int) $goal['createdAt']->format('m') - 1]
                . ' '
                . $goal['createdAt']->format('Y')
                . ' в '
                . $goal['createdAt']->format('H:i'),
            'createdAtDatetime'       => $goal['createdAt'],
            'completionCriteria'      => $goal['completionCriteria'],
            'vectorType'              => $goal['vectorType'],
            'type'                    => $goal['type'],
            'resources'               => $goal['resources'],
            'ecologicalCompatibility' => $goal['ecologicalCompatibility'],
            'makeHabitDaysQuantity'   => $goal['makeHabitDaysQuantity'],
            'workWeekDays'            => $goal['workWeekDays'],
            'dayStart'                => $goal['dayStart'],
            'whoCanSee'               => $goal['whoCanSee'],
            'whoCanComment'           => $goal['whoCanComment'],
            'endDatetime'             => $goal['endDatetime'],
            'wordValue'               => $goal['wordValue'],
            'status'                  => $goal['status'],
            'userId'                  => $goal['userId'],
            'username'                => $goal['username'],
            'userImageUrl'            => $goal['userImageUrl'],
            'userImageSmallUrl'       => $goal['userImageSmallUrl'],
            'groupId'                 => $goal['groupId'],
            'groupName'               => $goal['groupName'],
            'imageUrl'                => $goal['imageUrl'],
            'imageMidUrl'             => $goal['imageMidUrl'],
            'imageSmallUrl'           => $goal['imageSmallUrl'],
            'likesCount'              => $goal['likesCount'],
            'isTeamGoal'              => $goal['isTeamGoal'],
            'views'                   => $goal['views'],
            'subscribersQuantity'     => $this->goalFavoriteRepository->getGoalsSubscribersQuantity($goal['id']),
            'postsQuantity'           => $this->goalPostRepository->getGoalPostsQuantity($goal['id']),
            'goalStages'              => $goalStages,
            'progressPercentage'      => $progressPercentage,
            'timePercentage'          => $timePercentage,
            'isPossibleToFinishGoal'  => $goal['status'] === Goal::IN_PROGRESS,
            'statusReached'           => Goal::REACHED,
            'statusFailed'            => Goal::FAILED,
            'statusExpired'           => Goal::EXPIRED,
        ];
    }

    function progressPercent(
        \DateTime $start,
        \DateTime $end,
        ?\DateTime $now = null
    ): float {
        $now     ??= new \DateTime();                     // если $now не передали
        $total   = $end->getTimestamp() - $start->getTimestamp(); // всё окно в секундах
        $elapsed = $now->getTimestamp() - $start->getTimestamp(); // уже прошло
        if ($total <= 0) {                                     // защита от деления на 0
            return 0.0;
        }

        return round(($elapsed / $total) * 100);
        //        $percent = ($elapsed / $total) * 100;
        //        return max(0, min(100, $percent));                     // обрезаем к 0–100
    }
}
