<?php
declare(strict_types = 1);

namespace App\Controller\Private\Page;

use App\Repository\ChatMessageRepository;
use App\Responder\Private\Page\ChatMessageResponder;
use App\Service\Notification\Notificator;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ChatController
{
    public const PAGE_HEADER          = 'Чат';
    public const LIMIT_START_MESSAGES = 30;
    public const PAGE                 = 'chat';

    #[Route(
        path: '/chat/{userInterlocuterId}',
        name: 'private_page_chat_with_user',
        requirements: ['userInterlocuterId' => '\d+'],
        methods: ['GET']
    )]
    #[Route(
        path: '/chat',
        name: 'private_page_chat',
        methods: ['GET']
    )]
    #[IsGranted('ROLE_USER')]
    #[Template('celenator/personal/chat.html.twig')]
    public function __invoke(
        ?int $userInterlocuterId,
        UserResponseCreator $userResponseCreator,
        ChatMessageResponder $chatMessageResponder,
        ChatMessageRepository $chatMessageRepository,
        Notificator $notificator,
        UserInterface $user,
    ): array {
        $selfUserData = $userResponseCreator->getUserBaseData($user);
        $userData     = $selfUserData;
        try {

            if ($userInterlocuterId === $user->getId()) {
                $userInterlocuterId = null;
            }

            $chat = $chatMessageResponder($user, $userInterlocuterId, self::LIMIT_START_MESSAGES);

            $chatMessageRepository->updateMessagesIsSeenStatusByChatRoomId($user->getId(), $chat['activeRoomId']); //  TODO: это апдейтить только для активной комнаты

            return [
                'page'                 => self::PAGE,
                'header'               => self::PAGE_HEADER,
                'selfUser'             => $selfUserData,
                'userData'             => $userData,
                'notifications'        => $notificator->getUserNotifications($user->getId()),
                'userInterlocuterData' => $chat['userInterlocuterData'] ?? [],
                'messages'             => $chat['chatMessages'] ?? [],
                'chatRooms'            => $chat['chatRooms'],
                'activeRoomId'         => $chat['activeRoomId'],
                'usersIdsWithNotSeenMessages'         => $chat['usersIdsWithNotSeenMessages'],
            ];
        } catch (\Throwable $exception) {
            $ggg = 1;

            return [
                'page'                 => self::PAGE,
                'header'               => self::PAGE_HEADER,
                'selfUser'             => $selfUserData,
                'userData'             => $userData,
                'notifications'        => $notificator->getUserNotifications($user->getId()),
                'userInterlocuterData' => [],
                'messages'             => [],
                'error'                => 'error'
            ];
        }
    }
}
