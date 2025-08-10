<?php
declare(strict_types = 1);

namespace App\Responder\Private\Page;

use App\Repository\GoalRepository;
use App\Service\ResponseDataCreator\GoalListResponseCreator;

class SubscriptionsResponder
{
    public function __construct(
        private readonly GoalRepository $goalRepository,
        private readonly GoalListResponseCreator $goalsResponseCreator
    ) {
    }

    public function __invoke(int $userId): array
    {
        $goalsFromDB = $this->goalRepository->getUserSubcribedGoalsList($userId, 100);
        $goals       = $this->goalsResponseCreator->getGoals($goalsFromDB);

        return $goals ?? [];
    }
}
