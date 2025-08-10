<?php
declare(strict_types = 1);

namespace App\Entity;

use App\Entity\Traits\CreatedAtTrait;
use App\Entity\Traits\IdTrait;
use App\Repository\FriendshipRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'friendship')]
#[ORM\Entity(repositoryClass: FriendshipRepository::class)]
class Friendship
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    use IdTrait;
    use CreatedAtTrait;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'sentFriendRequests')]
    #[ORM\JoinColumn(nullable: false)]
    private User   $requester; // Тот, кто отправил запрос

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => 0])]
    private bool   $isRequesterSubmit = false;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'receivedFriendRequests')]
    #[ORM\JoinColumn(nullable: false)]
    private User   $receiver; // Тот, кому отправили

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => 0])]
    private bool   $isRecieverSubmit  = false;

    public function getFriendshipStatus(): string
    {
        return self::defineFriendshipStatus($this->isRequesterSubmit, $this->isRecieverSubmit);
//        if ($this->isRequesterSubmit && $this->isRecieverSubmit) {
//            return self::STATUS_ACCEPTED;
//        } elseif (
//            ($this->isRequesterSubmit && !$this->isRecieverSubmit)
//            ||
//            (!$this->isRequesterSubmit && $this->isRecieverSubmit)
//        ) {
//            return self::STATUS_PENDING;
//        }
//
//        return self::STATUS_REJECTED;
    }

    public static function defineFriendshipStatus(bool $isRequesterSubmit, bool $isRecieverSubmit): string
    {
        if ($isRequesterSubmit && $isRecieverSubmit) {
            return self::STATUS_ACCEPTED;
        } elseif (
            ($isRequesterSubmit && !$isRecieverSubmit)
            ||
            (!$isRequesterSubmit && $isRecieverSubmit)
        ) {
            return self::STATUS_PENDING;
        }

        return self::STATUS_REJECTED;
    }

    public function getRequester(): User
    {
        return $this->requester;
    }

    public function setRequester(User $requester): Friendship
    {
        $this->requester = $requester;

        return $this;
    }

    public function getReceiver(): User
    {
        return $this->receiver;
    }

    public function setReceiver(User $receiver): Friendship
    {
        $this->receiver = $receiver;

        return $this;
    }

    public function isRequesterSubmit(): bool
    {
        return $this->isRequesterSubmit;
    }

    public function setIsRequesterSubmit(bool $isRequesterSubmit): Friendship
    {
        $this->isRequesterSubmit = $isRequesterSubmit;

        return $this;
    }

    public function isRecieverSubmit(): bool
    {
        return $this->isRecieverSubmit;
    }

    public function setIsRecieverSubmit(bool $isRecieverSubmit): Friendship
    {
        $this->isRecieverSubmit = $isRecieverSubmit;

        return $this;
    }
}