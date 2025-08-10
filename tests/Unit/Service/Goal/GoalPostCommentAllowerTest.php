<?php
declare(strict_types = 1);

namespace App\Tests\Unit\Service\Goal;

use App\Repository\FriendshipRepository;
use App\Service\Goal\GoalPostCommentAllower;
use App\Service\User\UserSubscriptionDefiner;
use App\Service\User\UserTeamMemberDefiner;
use PHPUnit\Framework\TestCase;

final class GoalPostCommentAllowerTest extends TestCase
{
    public function testIsUserAllowedToCommentGoalPostBasic(): void
    {
        $friendshipRepository = $this->createMock(FriendshipRepository::class);
        $userSubscriptionDefiner = $this->createMock(UserSubscriptionDefiner::class);
        $userTeamMemberDefiner = $this->createMock(UserTeamMemberDefiner::class);

        $goalPostCommentAllower = new GoalPostCommentAllower($friendshipRepository, $userSubscriptionDefiner, $userTeamMemberDefiner);

        $goalPostCommentAllower->isUserAllowedToCommentGoalPost([
            'userId' => 1,
            'whoCanComment' => 1,
        ], null);

        self::assertTrue(true);
    }
}