<?php
declare(strict_types = 1);

namespace App\Responder\Private\Page;

use App\Entity\User;
use App\Repository\ChatMessageRepository;
use App\Repository\ChatRoomRepository;
use App\Repository\UserRepository;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Doctrine\ORM\Exception\ORMException;

class ChatMessageResponder
{
    public function __construct(
        private readonly ChatMessageRepository $chatMessageRepository,
        private readonly ChatRoomRepository $chatRoomRepository,
        private readonly UserRepository $userRepository,
        private readonly UserResponseCreator $userResponseCreator,
    ) {
    }

    /**
     * @throws ORMException
     */
    public function __invoke(User $user, ?int $userInterlocuterId, int $limit = 10, int $offset = 0): array
    {
        //        $chatRooms    = $this->chatRoomRepository-> getChatRoomsByUserId($user->getId(), $userInterlocuterId);
        $chatRooms    = $this->chatRoomRepository->getChatRoomsByUserIdWithInterlocuterActiveRoom($user->getId(), $userInterlocuterId);
        $activeRoomId = 0;

        if (!empty($chatRooms)) {
            $chatRoomsIds                = array_column($chatRooms, 'id');
            $usersIdsWithNotSeenMessages = $this->chatMessageRepository->getUsersIdsWithNotSeenMessages($chatRoomsIds, $user->getId());
            foreach ($chatRooms as &$chatRoomItem) {
                if (in_array($chatRoomItem['userId'], $usersIdsWithNotSeenMessages)) {
                    $chatRoomItem['isNewMessages'] = true;
                } else {
                    $chatRoomItem['isNewMessages'] = false;
                }
            }

            $withNew = [];
            $withoutNew = [];

            foreach ($chatRooms as $chatRoom) {
                if (!empty($chatRoom['isNewMessages'])) {
                    $withNew[] = $chatRoom;
                } else {
                    $withoutNew[] = $chatRoom;
                }
            }

            // собираем итоговый массив
            $chatRooms = array_merge($withNew, $withoutNew);
        }

        if (!empty($userInterlocuterId) && !empty($chatRooms)) {
            foreach ($chatRooms as $chatRoom) {
                if ($chatRoom['active'] === true) {
                    $activeRoomId = $chatRoom['id'];
                }
            }
        }

        if (empty($userInterlocuterId) && !empty($chatRooms)) {
            $userInterlocuterId = $chatRooms[0]['userId'];
            $activeRoomId       = $chatRooms[0]['id'];
        }

        if (!empty($activeRoomId)) {
            $chatMessages = $this->chatMessageRepository->getLastMessagesByRoomIdAdaptated(
                $user->getId(),
                $userInterlocuterId,
                $activeRoomId,
                $limit,
                $offset
            );
        }

        if (empty($activeRoomId) && !empty($userInterlocuterId)) {
            $chatRoomId  = $this->chatRoomRepository->getOrCreateChatRoom($user->getId(), $userInterlocuterId);
            $newChatRoom = $this->chatRoomRepository->getChatRoomDataById($chatRoomId);
            if (!empty($newChatRoom)) {
                $activeRoomId          = $chatRoomId;
                $newChatRoom['active'] = true;
                array_unshift($chatRooms, $newChatRoom);
            }
        }

        if (!empty($userInterlocuterId)) {
            $userInterlocuter     = $this->userRepository->getUserById($userInterlocuterId);
            $userInterlocuterData = $this->userResponseCreator->getUserBaseData($userInterlocuter);
        }

        return [
            'chatRooms'                   => $chatRooms,
            'chatMessages'                => $chatMessages ?? [],
            'userInterlocuterData'        => $userInterlocuterData ?? [],
            'activeRoomId'                => $activeRoomId,
            'usersIdsWithNotSeenMessages' => $usersIdsWithNotSeenMessages ?? [],
        ];
        //        $chatMessages = $this->chatMessageRepository->getLastMessages($user->getId(), $userInterlocuterId, $limit, $offset);
    }
}