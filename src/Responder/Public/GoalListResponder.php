<?php
declare(strict_types = 1);

namespace App\Responder\Public;

use App\Celenator\Domain\DTO\GoalListParamDto;
use App\Repository\GoalRepository;
use App\Service\ResponseDataCreator\GoalListResponseCreator;

class GoalListResponder
{
    public function __construct(
        private readonly GoalRepository $goalRepository,
        private readonly GoalListResponseCreator $goalListResponseCreator,
    ) {
    }

    public function __invoke(GoalListParamDto $goalListParamDto): array
    {
        $goalsFromDB  = $this->goalRepository->getGoalsList($goalListParamDto);
        $goals        = $this->goalListResponseCreator->getGoals($goalsFromDB);

        return $goals ?? [];
    }
}