<?php
declare(strict_types = 1);

namespace App\Responder\Private\Page;

use App\Repository\FriendshipRepository;

class FriendsResponder
{
    public function __construct(
        private readonly FriendshipRepository $friendshipRepository,
    ) {
    }

    public function __invoke(int $userId, int $limit = 10, ?int $offset = null): array
    {
        return $this->friendshipRepository->findAcceptedAndPendingFriends($userId, $limit, $offset);
    }
}