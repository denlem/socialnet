<?php
declare(strict_types = 1);

namespace App\Service\User;

use App\Entity\GoalTeamMember;
use Symfony\Component\Security\Core\User\UserInterface;

class UserTeamMemberDefiner
{
    // TODO: нужен рефакторинг чтобы не грузило базу в цикле гетами
    public function isUserTeamMemberOfGoal(UserInterface $user, int $goalId): bool
    {
        $isTeamMember = false;
        $teamMembers                 = $user->getGoalTeamMembers();
        if (!$teamMembers->isEmpty()) {
            /** @var GoalTeamMember $teamMember */
            foreach ($teamMembers as $teamMember) {
                if ($goalId === $teamMember->getGoal()->getId()) {
                    $isTeamMember = true;
                    break;
                }
            }
        }

        return $isTeamMember;
    }
}