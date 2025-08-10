<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\ChatRoom;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Exception;

/**
 * @method ChatRoom|null find($id, $lockMode = null, $lockVersion = null)
 * @method ChatRoom|null findOneBy(array $criteria, array $orderBy = null)
 * @method ChatRoom[]    findAll()
 * @method ChatRoom[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ChatRoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChatRoom::class);
    }

    public function getChatRoomById(int $id): ?ChatRoom
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function getChatRoomIdByUsers(int $userIdFirst, int $userIdSecond): int
    {
        $result = $this
            ->createQueryBuilder('chatRoom')
            ->select([
                'chatRoom.id as id',
            ])
            ->orWhere('IDENTITY(chatRoom.userCreator) = :userIdFirst AND IDENTITY(chatRoom.userInvited) = :userIdSecond')
            ->orWhere('IDENTITY(chatRoom.userCreator) = :userIdSecond AND IDENTITY(chatRoom.userInvited) = :userIdFirst')
            ->setParameter('userIdFirst', $userIdFirst)
            ->setParameter('userIdSecond', $userIdSecond)
            ->getQuery()
            ->getOneOrNullResult();

        return $result['id'] ?? 0;
    }

    /**
     * @throws ORMException
     */
    public function getOrCreateChatRoom(int $userIdFirst, int $userIdSecond): ?int
    {
        if (empty($userIdFirst) || empty($userIdSecond) || $userIdFirst === $userIdSecond) {
            throw new Exception('Ошибка: два раза указан один и тот же пользователи для чата');
        }
        $chatRoomId = $this->getChatRoomIdByUsers($userIdFirst, $userIdSecond);

        if ($chatRoomId) {
            return $chatRoomId;
        }

        $entityManager = $this->getEntityManager();
        $entity        = (new ChatRoom())
            ->setUserCreator($entityManager->getReference(User::class, $userIdFirst))
            ->setUserInvited($entityManager->getReference(User::class, $userIdSecond))
            ->setCreatedAt(new \DateTime());
        $entityManager->persist($entity);
        $entityManager->flush();

        return $entity->getId();
    }

    public function getChatRoomDataById(int $roomId): array
    {
        $result = $this
            ->createQueryBuilder('chatRoom')
            ->select([
                'chatRoom.id as id',
                'userCreator.id as userCreatorId',
                'userCreator.username as userCreatorUsername',
                'userInvited.id as userInvitedId',
                'userInvited.username as userInvitedUsername',
            ])
            ->andWhere('chatRoom.id = :roomId')
            ->leftJoin('chatRoom.userCreator', 'userCreator')
            ->leftJoin('chatRoom.userInvited', 'userInvited')
            ->setParameter('roomId', $roomId)
            ->getQuery()
            ->getResult();

        if (!empty($result)) {
            $chatRoom       = $result[0];
            $chatRoomResult = [
                'id'       => $chatRoom['id'],
                'userId'   => $chatRoom['userInvitedId'],
                'username' => $chatRoom['userInvitedUsername'],
                'active'   => false,
            ];
        }

        return $chatRoomResult ?? [];
    }

    public function getChatRoomsByUserIdWithInterlocuterActiveRoom(int $userId, ?int $userInterlocuterId): array
    {
        $result = $this
            ->createQueryBuilder('chatRoom')
            ->select([
                'chatRoom.id as id',
                'userCreator.id as userCreatorId',
                'userCreator.username as userCreatorUsername',
                'userInvited.id as userInvitedId',
                'userInvited.username as userInvitedUsername',
            ])
            ->orWhere('chatRoom.userCreator = :userId')
            ->orWhere('chatRoom.userInvited = :userId')
            ->leftJoin('chatRoom.userCreator', 'userCreator')
            ->leftJoin('chatRoom.userInvited', 'userInvited')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getResult();

        foreach ($result as $chatRoom) {
            if ((int) $chatRoom['userCreatorId'] === $userId) {
                $chatRooms[] = [
                    'id'       => $chatRoom['id'],
                    'userId'   => $chatRoom['userInvitedId'],
                    'username' => $chatRoom['userInvitedUsername'],
                    'active'   => $chatRoom['userInvitedId'] === $userInterlocuterId,
                ];
            } else {
                $chatRooms[] = [
                    'id'       => $chatRoom['id'],
                    'userId'   => $chatRoom['userCreatorId'],
                    'username' => $chatRoom['userCreatorUsername'],
                    'active'   => $chatRoom['userCreatorId'] === $userInterlocuterId,
                ];
            }
        }

        return $chatRooms ?? [];
    }
}