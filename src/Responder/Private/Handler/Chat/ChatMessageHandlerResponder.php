<?php
declare(strict_types = 1);

namespace App\Responder\Private\Handler\Chat;

use App\Entity\ChatMessage;
use App\Entity\ChatRoom;
use App\Entity\User;
use App\Exception\ChatMessageException;
use App\Exception\ChatRoomNotFoundException;
use App\Repository\ChatRoomRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;

class ChatMessageHandlerResponder
{
    private int $chatRoomId = 0;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ChatRoomRepository $chatRoomRepository,
    ) {
    }

    /**
     * @throws ChatMessageException
     * @throws ORMException
     */
    public function addMessage(string $content, int $userRecipientId, int $userSenderId): void
    {
        $this->validate($content, $userRecipientId, $userSenderId);

        $chatRoomId = $this->chatRoomRepository->getOrCreateChatRoom($userSenderId, $userRecipientId);

        $message = (new ChatMessage())
            ->setUserSender($this->em->getReference(User::class, $userSenderId))
            ->setUserRecipient($this->em->getReference(User::class, $userRecipientId))
            ->setContent($content)
            ->setCreatedAt(new \DateTime())
            ->setChatRoom($this->em->getReference(ChatRoom::class, $chatRoomId));

        $this->em->persist($message);
        $this->em->flush();
    }

    /**
     * @param string $content
     * @param int    $userRecipientId
     * @param int    $userSenderId
     *
     * @return void
     * @throws ChatMessageException
     */
    private function validate(string $content, int $userRecipientId, int $userSenderId): void
    {
        if (empty($content)) {
            throw new ChatMessageException('Ошибка: Пустое сообщение отправленное в чат');
        }
        if (empty($userRecipientId)) {
            throw new ChatMessageException('Ошибка адреса получателя');
        }
        if (empty($userSenderId)) {
            throw new ChatMessageException('Ошибка адреса отправителя');
        }
    }
}