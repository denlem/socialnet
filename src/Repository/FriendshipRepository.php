<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\Friendship;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Friendship|null find($id, $lockMode = null, $lockVersion = null)
 * @method Friendship|null findOneBy(array $criteria, array $orderBy = null)
 * @method Friendship[]    findAll()
 * @method Friendship[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FriendshipRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Friendship::class);
    }

    public function findFriendshipRequestFromUser(int $currentUserId, int $requestedUserId): ?Friendship
    {
        return $this->createQueryBuilder('friendship')
            ->orWhere(
                '(friendship.requester = :currentUserId AND friendship.receiver = :requestedUserId AND friendship.isRequesterSubmit = true)'
            )
            ->orWhere(
                '(friendship.requester = :requestedUserId AND friendship.receiver = :currentUserId AND friendship.isRecieverSubmit = true)'
            )
            ->setParameter('currentUserId', $currentUserId)
            ->setParameter('requestedUserId', $requestedUserId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAvailableFriendshipBetween(int $currentUserId, int $requestedUserId): ?array
    {
        return $this->createQueryBuilder('friendship')
            ->orWhere(
                '(friendship.requester = :currentUserId AND friendship.receiver = :requestedUserId AND friendship.isRequesterSubmit = false)'
            )
            ->orWhere(
                '(friendship.requester = :requestedUserId AND friendship.receiver = :currentUserId AND friendship.isRecieverSubmit = false)'
            )
            ->setParameter('currentUserId', $currentUserId)
            ->setParameter('requestedUserId', $requestedUserId)
            ->getQuery()
            ->getResult();
    }

    public function findAcceptedFriendsIds(int $userId): array
    {
        $result = $this->createQueryBuilder('friendship')
            ->select([
                'friendship.id as id',
                'IDENTITY(friendship.requester) as userRequesterId',
                'IDENTITY(friendship.receiver) as userReceiverId',
            ])
            ->andWhere('friendship.requester = :userId OR friendship.receiver = :userId')
            ->andWhere('friendship.isRequesterSubmit = true')
            ->andWhere('friendship.isRecieverSubmit = true')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getResult();

        $friendsIds = [];
        foreach ($result as $friendship) {
            if ($friendship['userRequesterId'] !== $userId) {
                $friendsIds[] = $friendship['userRequesterId'];
            } else {
                $friendsIds[] = $friendship['userReceiverId'];
            }
        }

        return $friendsIds;
    }

    /**
     * Получить список подтверждённых друзей пользователя
     */
    public function findAcceptedAndPendingFriends(int $userId, int $limit = 10, ?int $offset = null): array
    {
        $qb = $this->createQueryBuilder('friendship')
            ->select([
                'friendship.id as id',
                'friendship.isRequesterSubmit as isRequesterSubmit',
                'friendship.isRecieverSubmit as isRecieverSubmit',
                'userRequester.id as userRequesterId',
                'userRequester.username as userRequesterUsername',
                'userRequester.imageSmallUrl as userRequesterImageSmallUrl',
                'userReceiver.id as userReceiverId',
                'userReceiver.username as userReceiverUsername',
                'userReceiver.imageSmallUrl as userReceiverImageSmallUrl',
            ])
            ->join('friendship.requester', 'userRequester')
            ->join('friendship.receiver', 'userReceiver')
            ->andWhere('friendship.requester = :userId OR friendship.receiver = :userId')
            ->andWhere('friendship.isRequesterSubmit = true OR friendship.isRecieverSubmit = true')
            ->setParameter('userId', $userId)
            ->orderBy('friendship.id', 'DESC');

        if ($offset !== null) {
            $qb->setFirstResult($offset);
        }

        $result = $qb->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $newFriendship = [];
        if (!empty($result)) {
            foreach ($result as $friendship) {
                $itemFriendship           = [];
                $itemFriendship['status'] = Friendship::defineFriendshipStatus(
                    $friendship['isRequesterSubmit'],
                    $friendship['isRecieverSubmit']
                );

                if ($friendship['userRequesterId'] !== $userId) {
                    $itemFriendship['userId']        = $friendship['userRequesterId'];
                    $itemFriendship['username']      = $friendship['userRequesterUsername'];
                    $itemFriendship['imageSmallUrl'] = $friendship['userRequesterImageSmallUrl'];
                    if ($itemFriendship['status'] !== Friendship::STATUS_ACCEPTED) {
                        if ($friendship['isRequesterSubmit'] === true) {
                            $itemFriendship['isRequester'] = false;
                        } else {
                            $itemFriendship['isRequester'] = true;
                        }
                    }
                } else {
                    $itemFriendship['userId']        = $friendship['userReceiverId'];
                    $itemFriendship['username']      = $friendship['userReceiverUsername'];
                    $itemFriendship['imageSmallUrl'] = $friendship['userReceiverImageSmallUrl'];
                    if ($itemFriendship['status'] !== Friendship::STATUS_ACCEPTED) {
                        if ($friendship['isRequesterSubmit'] === true) {
                            $itemFriendship['isRequester'] = true;
                        } else {
                            $itemFriendship['isRequester'] = false;
                        }
                    }
                }

                $itemFriendship['id'] = $friendship['id'];
                $newFriendship[]      = $itemFriendship;
            }
        }

        return $newFriendship;
    }

    /**
     * Найти запрос дружбы между двумя пользователями
     */
    public function findFriendshipBetween(int $currentUserId, int $requestedUserId): ?Friendship
    {
        return $this->createQueryBuilder('friendship')
            ->orWhere('(friendship.requester = :currentUserId AND friendship.receiver = :requestedUserId)')
            ->orWhere('(friendship.requester = :requestedUserId AND friendship.receiver = :currentUserId)')
            ->setParameter('currentUserId', $currentUserId)
            ->setParameter('requestedUserId', $requestedUserId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Найти запрос дружбы между двумя пользователями
     */
    public function findRequestToFriendshipBetween(int $currentUserId, int $requestedUserId): ?Friendship
    {
        return $this->createQueryBuilder('friendship')
            ->orWhere('(friendship.requester = :currentUserId AND friendship.receiver = :requestedUserId)')
            ->orWhere('(friendship.requester = :requestedUserId AND friendship.receiver = :currentUserId)')
            ->setParameter('currentUserId', $currentUserId)
            ->setParameter('requestedUserId', $requestedUserId)
            ->getQuery()
            ->getOneOrNullResult();
    }
}