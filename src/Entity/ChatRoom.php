<?php
declare(strict_types = 1);

namespace App\Entity;

use App\Entity\Traits\CreatedAtTrait;
use App\Entity\Traits\IdTrait;
use App\Entity\Traits\IsDeletedTrait;
use App\Repository\ChatRoomRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'chat_room')]
#[ORM\Entity(repositoryClass: ChatRoomRepository::class)]
class ChatRoom
{
    use IdTrait;
    use CreatedAtTrait;
    use IsDeletedTrait;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_creator', nullable: false, onDelete: 'CASCADE')]
    private User $userCreator;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_invited', nullable: false, onDelete: 'CASCADE')]
    private User $userInvited;

    public function getUserCreator(): User
    {
        return $this->userCreator;
    }

    public function setUserCreator(User $userCreator): ChatRoom
    {
        $this->userCreator = $userCreator;

        return $this;
    }

    public function getUserInvited(): User
    {
        return $this->userInvited;
    }

    public function setUserInvited(User $userInvited): ChatRoom
    {
        $this->userInvited = $userInvited;

        return $this;
    }
}