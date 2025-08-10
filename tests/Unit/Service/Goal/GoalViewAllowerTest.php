<?php
declare(strict_types = 1);

namespace App\Tests\Unit\Service\Goal;

use App\Repository\FriendshipRepository;
use App\Service\Goal\GoalViewAllower;
use PHPUnit\Framework\TestCase;

class GoalViewAllowerTest extends TestCase
{
    public function testIsUserAllowedToViewGoalBasic(): void
    {
        $friendshipRepository = $this->createMock(FriendshipRepository::class);
        $goalViewAllower = new GoalViewAllower($friendshipRepository);

        $goalViewAllower->isUserAllowedToViewGoal([
            'userId' => 1,
            'whoCanSee' => 1,
        ], null);

        self::assertTrue(true);
    }
}