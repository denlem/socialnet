<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\ChatMessage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ChatMessage|null find($id, $lockMode = null, $lockVersion = null)
 * @method ChatMessage|null findOneBy(array $criteria, array $orderBy = null)
 * @method ChatMessage[]    findAll()
 * @method ChatMessage[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ChatMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChatMessage::class);
    }

    public function getChatMessageById(int $id): ?ChatMessage
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function updateAllMessagesIsSeenStatus(int $userRecipientId): void
    {
        $this
            ->createQueryBuilder('chatMessage')
            ->update()
            ->set('chatMessage.isSeen', true)
            ->andWhere('chatMessage.userRecipient = :userRecipientId')
            ->andWhere('chatMessage.isSeen = false')
            ->setParameter('userRecipientId', $userRecipientId)
            ->getQuery()
            ->execute();
    }

    public function updateMessagesIsSeenStatusByChatRoomId(int $userRecipientId, int $chatRoomId): void
    {
        $this
            ->createQueryBuilder('chatMessage')
            ->update()
            ->set('chatMessage.isSeen', true)
            ->andWhere('chatMessage.chatRoom = :chatRoomId')
            ->andWhere('chatMessage.userRecipient = :userRecipientId')
            ->andWhere('chatMessage.isSeen = false')
            ->setParameter('chatRoomId', $chatRoomId)
            ->setParameter('userRecipientId', $userRecipientId)
            ->getQuery()
            ->execute();
    }

    public function updateMessagesIsSeenStatus(int $userSenderId, int $userRecipientId): void
    {
        $this
            ->createQueryBuilder('chatMessage')
            ->update()
            ->set('chatMessage.isSeen', true)
            ->andWhere('chatMessage.userSender = :userSenderId')
            ->andWhere('chatMessage.userRecipient = :userRecipientId')
            ->andWhere('chatMessage.isSeen = false')
            ->setParameter('userSenderId', $userSenderId)
            ->setParameter('userRecipientId', $userRecipientId)
            ->getQuery()
            ->execute();
    }

    public function isExistsNotSeenMessagesByUserId(int $userId): bool
    {
        return (bool) $this->createQueryBuilder('chatMessage')
            ->andWhere('chatMessage.userRecipient = :userId')
            ->andWhere('chatMessage.isSeen = false')
            ->setParameter('userId', $userId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getUsersIdsWithNotSeenMessages(array $chatRoomIds, int $userRecipientId): array
    {
        if (empty($chatRoomIds)) {
            return [];
        }

        $result = $this
            ->createQueryBuilder('chatMessage')
            ->select([
                'IDENTITY(chatMessage.userSender) as userSenderId',
            ])
            ->andWhere('chatMessage.isSeen = false')
            ->andWhere('chatMessage.userRecipient = :userRecipientId')
            ->andWhere('chatMessage.chatRoom IN (:chatRoomIds)')
            ->setParameter('chatRoomIds', $chatRoomIds)
            ->setParameter('userRecipientId', $userRecipientId)
            ->groupBy('chatMessage.userSender')
            ->getQuery()
            ->getResult();

        return array_column($result, 'userSenderId');
    }

    public function getLastMessagesByRoomId(int $chatRoomId, int $limit = 10, int $offset = 0): array
    {
        $qb = $this
            ->createQueryBuilder('chatMessage')
            ->select([
                'chatMessage.id as id',
                'chatMessage.content as content',
                'chatMessage.isSeen as isSeen',
                'userSender.id as userSenderId',
                'userSender.username as userSenderUsername',
                'userRecipient.id as userRecipientId',
                'userRecipient.username as userRecipientUsername',
            ])
            ->andWhere('chatMessage.chatRoom = :chatRoomId')
            ->leftJoin('chatMessage.userSender', 'userSender')
            ->leftJoin('chatMessage.userRecipient', 'userRecipient')
            ->setParameter('chatRoomId', $chatRoomId)
            ->orderBy('chatMessage.id', 'DESC');

        $qb->setFirstResult($offset);

        return $qb->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getLastMessagesByRoomIdAdaptated(
        int $userOwnerId,
        int $userInterlocuterId,
        int $chatRoomId,
        int $limit = 10,
        int $offset = 0
    ): array {
        $chatMessages = $this->getLastMessagesByRoomId(
            $chatRoomId,
            $limit,
            $offset
        );

        $newChatMessages = [];
        foreach ($chatMessages as &$chatMessage) {
            if (
                ($chatMessage['userSenderId'] === $userOwnerId && $chatMessage['userRecipientId'] === $userInterlocuterId)
                || ($chatMessage['userSenderId'] === $userInterlocuterId && $chatMessage['userRecipientId'] === $userOwnerId)
            ) {
                if ($userOwnerId === $chatMessage['userSenderId']) {
                    $chatMessage['isOwnedMessage'] = true;
                } else {
                    $chatMessage['isOwnedMessage'] = false;
                }
                unset(
                    $chatMessage['userRecipientId'],
                    $chatMessage['userRecipientUsername'],
                );
                $newChatMessages[] = $chatMessage;
            }
        }

        if (!empty($newChatMessages)) {
            $newChatMessages = array_reverse($newChatMessages);
        }

        return $newChatMessages;
    }
}