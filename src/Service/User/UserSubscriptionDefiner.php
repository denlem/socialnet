<?php
declare(strict_types = 1);

namespace App\Service\User;

use App\Entity\GoalFavorite;
use Symfony\Component\Security\Core\User\UserInterface;

class UserSubscriptionDefiner
{
    // TODO: нужен рефакторинг чтобы не грузило базу в цикле гетами
    public function isUserSubscribedToGoal(UserInterface $user, int $goalId): bool
    {
        $isSubscribed = false;
        $subscriptions              = $user->getGoalsFavorite();
        if (!$subscriptions->isEmpty()) {
            /** @var GoalFavorite $subscription */
            foreach ($subscriptions as $subscription) {
                if ($goalId === $subscription->getGoal()->getId()) {
                    $isSubscribed = true;
                    break;
                }
            }
        }

        return $isSubscribed;
    }
}