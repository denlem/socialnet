<?php
declare(strict_types = 1);

namespace App\Service\Goal;

use App\Entity\Goal;
use App\Repository\FriendshipRepository;

class GoalViewAllower
{
    public function __construct(private readonly FriendshipRepository $friendshipRepository)
    {
    }

    public function isUserAllowedToViewGoal(array $goal, ?array $params = []): bool
    {
        $user = $params['user'] ?? null;
        $goalUserId = $goal['userId'];

        $whoCanSee = $goal['whoCanSee'];
        if ($whoCanSee === Goal::VISIBLE_FOR_ALL) {
            return true;
        }

        if ($whoCanSee === Goal::VISIBLE_FOR_REGISTERED_USERS && $user !== null) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($goalUserId === $user->getId()) {
            return true;
        }

        if ($whoCanSee === Goal::VISIBLE_FOR_FRIENDS_AND_SUBSCRIBERS) {
            $userFriends = $this->friendshipRepository->findAcceptedFriendsIds($goalUserId);
            if (in_array($user->getId(), $userFriends) || $params['isSubscribed']) {
                return true;
            }
        }

        if ($whoCanSee === Goal::VISIBLE_FOR_FRIENDS) {
            $userFriends = $this->friendshipRepository->findAcceptedFriendsIds($goalUserId);
            if (in_array($user->getId(), $userFriends)) {
                return true;
            }
        }

        if ($whoCanSee === Goal::VISIBLE_FOR_SUBSCRIBERS) {
            if ($params['isSubscribed']) {
                return true;
            }
        }

        if ($whoCanSee === Goal::VISIBLE_FOR_TEAM_MEMBER) {
            if ($params['isTeamMember']) {
                return true;
            }
        }

        if ($whoCanSee === Goal::VISIBLE_FOR_AUTHOR ) {
            if ($goalUserId === $user->getId()) {
                return true;
            }
        }

        return false;
    }
}