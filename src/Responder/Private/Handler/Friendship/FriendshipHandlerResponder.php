<?php
declare(strict_types = 1);

namespace App\Responder\Private\Handler\Friendship;

use App\Entity\Friendship;
use App\Entity\User;
use App\Repository\FriendshipRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;

class FriendshipHandlerResponder
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FriendshipRepository $friendshipRepository,
    ) {
    }

    /**
     * @throws ORMException
     */
    public function sendFriendRequest(int $currentUserId, int $requestedUserId): void
    {
        if ($currentUserId === $requestedUserId) {
            throw new \InvalidArgumentException('Нельзя добавить в друзья самого себя.');
        }

        $existingFriendship = $this->friendshipRepository->findFriendshipRequestFromUser($currentUserId, $requestedUserId);
        if ($existingFriendship !== null) {
            throw new \RuntimeException('Запрос уже существует или вы уже друзья.');
        }

        $availableFriendshipBetweenUsers = $this->friendshipRepository->findAvailableFriendshipBetween($currentUserId, $requestedUserId);

        if (count($availableFriendshipBetweenUsers) > 1) {
            throw new \RuntimeException('Системная ошибка. Задвоение записей в таблице дружбы');
        }

        if (count($availableFriendshipBetweenUsers) === 1) {
            /** @var Friendship $friendship */
            $friendship = $availableFriendshipBetweenUsers[0];
            if ($friendship->getRequester()->getId() === $currentUserId) {
                $friendship->setIsRequesterSubmit(true);
            } else {
                $friendship->setIsRecieverSubmit(true);
            }
        } else {
            $friendship = new Friendship();
            $friendship->setRequester($this->em->getReference(User::class, $currentUserId))
                ->setReceiver($this->em->getReference(User::class, $requestedUserId))
                ->setCreatedAt(new \DateTime())
                ->setIsRequesterSubmit(true);
            $this->em->persist($friendship);
        }
        $this->em->flush();
    }
}