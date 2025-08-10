<?php
declare(strict_types = 1);

namespace App\Service\Goal;

use App\Entity\Goal;
use App\Repository\FriendshipRepository;
use App\Service\User\UserSubscriptionDefiner;
use App\Service\User\UserTeamMemberDefiner;

class GoalPostCommentAllower
{
    public function __construct(
        private readonly FriendshipRepository $friendshipRepository,
        private readonly UserSubscriptionDefiner $userSubscriptionDefiner,
        private readonly UserTeamMemberDefiner $userTeamMemberDefiner,
    ) {
    }

    public function isUserAllowedToCommentGoalPost(array $goal, ?array $params = []): bool
    {
        $user = $params['user'] ?? null;
        $goalUserId = $goal['userId'];

        $whoCanComment = $goal['whoCanComment'];
        if ($whoCanComment === Goal::COMMENTED_BY_EVERYONE) {
            return true;
        }

        if ($whoCanComment === Goal::COMMENTED_BY_REGISTERED_USERS && $user !== null) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($goalUserId === $user->getId()) {
            return true;
        }

        if ($whoCanComment === Goal::COMMENTED_BY_FRIENDS_AND_SUBSCRIBERS) {
            $userFriends = $this->friendshipRepository->findAcceptedFriendsIds($goalUserId);
            if (!array_key_exists('isSubscribed', $params)) {
                $params['isSubscribed'] = $this->userSubscriptionDefiner->isUserSubscribedToGoal($user, $goal['id']);
            }
            if (in_array($user->getId(), $userFriends) || $params['isSubscribed']) {
                return true;
            }
        }

        if ($whoCanComment === Goal::COMMENTED_BY_FRIENDS) {
            $userFriends = $this->friendshipRepository->findAcceptedFriendsIds($goalUserId);
            if (in_array($user->getId(), $userFriends)) {
                return true;
            }
        }

        if ($whoCanComment === Goal::COMMENTED_BY_SUBSCRIBERS) {
            if (!array_key_exists('isSubscribed', $params)) {
                $params['isSubscribed'] = $this->userSubscriptionDefiner->isUserSubscribedToGoal($user, $goal['id']);
            }
            if ($params['isSubscribed']) {
                return true;
            }
        }

        if ($whoCanComment === Goal::COMMENTED_BY_TEAM_MEMBER) {
            if (!array_key_exists('isTeamMember', $params)) {
                $params['isTeamMember'] = $this->userTeamMemberDefiner->isUserTeamMemberOfGoal($user, $goal['id']);
            }
            if ($params['isTeamMember']) {
                return true;
            }
        }

        if ($whoCanComment === Goal::COMMENTED_BY_AUTHOR ) {
            if ($goalUserId === $user->getId()) {
                return true;
            }
        }

        return false;
    }
}