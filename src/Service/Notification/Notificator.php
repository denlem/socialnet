<?php
declare(strict_types = 1);

namespace App\Service\Notification;

use App\Repository\ChatMessageRepository;
use App\Repository\GoalPostAnswerRepository;
use App\Responder\Private\Page\ChatMessageResponder;

class Notificator
{
    public function __construct(
        private ChatMessageRepository $chatMessageRepository,
        private GoalPostAnswerRepository $goalPostAnswerRepository,
    ) {
    }

    public function getUserNotifications(int $userId): array
    {
        return [
            'answers' => $this->goalPostAnswerRepository->isExistsNotSeenMessagesByUserId($userId),
            'chat' => $this->chatMessageRepository->isExistsNotSeenMessagesByUserId($userId),
            'subscribers' => false,
        ];
    }
}