<?php
declare(strict_types = 1);

namespace App\Entity;

use App\Entity\Traits\CreatedAtTrait;
use App\Entity\Traits\IdTrait;
use App\Repository\ChatMessageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'chat_message')]
#[ORM\Entity(repositoryClass: ChatMessageRepository::class)]
class ChatMessage
{
    use IdTrait;
    use CreatedAtTrait;

    #[ORM\Column(type: Types::TEXT)]
    private string $content;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_sender_id', nullable: false, onDelete: 'CASCADE')]
    private User $userSender;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_recipient_id', nullable: false, onDelete: 'CASCADE')]
    private User $userRecipient;

    #[ORM\ManyToOne(targetEntity: ChatRoom::class)]
    #[ORM\JoinColumn(name: 'chat_room_id', nullable: false)]
    private ChatRoom $chatRoom;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => 0])]
    private bool $isSeen = false;

    public function __construct()
    {
        if (!$this->createdAt) {
            $this->createdAt = new \DateTime();
        }
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): ChatMessage
    {
        $this->content = $content;

        return $this;
    }

    public function getUserSender(): User
    {
        return $this->userSender;
    }

    public function setUserSender(User $userSender): ChatMessage
    {
        $this->userSender = $userSender;

        return $this;
    }

    public function getUserRecipient(): User
    {
        return $this->userRecipient;
    }

    public function setUserRecipient(User $userRecipient): ChatMessage
    {
        $this->userRecipient = $userRecipient;

        return $this;
    }

    public function getChatRoom(): ChatRoom
    {
        return $this->chatRoom;
    }

    public function setChatRoom(ChatRoom $chatRoom): ChatMessage
    {
        $this->chatRoom = $chatRoom;

        return $this;
    }
}