<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\GoalPost;
use App\Entity\GoalPostAnswer;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method GoalPostAnswer|null find($id, $lockMode = null, $lockVersion = null)
 * @method GoalPostAnswer|null findOneBy(array $criteria, array $orderBy = null)
 * @method GoalPostAnswer[]    findAll()
 * @method GoalPostAnswer[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GoalPostAnswerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GoalPostAnswer::class);
    }

    public function getGoalPostAnswerById(int $id): ?GoalPostAnswer
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function getLastGoalPostsAnswersByUserId(int $userId, int $limit = 3, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('goalPostAnswer')
            ->select([
                'IDENTITY(goalPostAnswer.goalPost) as id',
                'goalPost.description as description',
                'goalPost.createdAt as createdAt',
                'goalPost.updatedAt as updatedAt',
                'goalPost.likesCount as likesCount',
                'goal.id as goalId',
                'goal.title as goalTitle',
                'user.id as userId',
                'user.username as username',
                'user.imageUrl as imageUrl',
                'user.imageSmallUrl as imageSmallUrl',
            ])
            ->join('goalPostAnswer.goalPost', 'goalPost')
            ->join('goalPost.user', 'user')
            ->join('goalPost.goal', 'goal')
            ->andWhere('goalPostAnswer.user = :userId')
            ->setParameter('userId', $userId);

        $qb->orderBy('goalPostAnswer.updatedAt', 'DESC');

        if ($offset !== null) {
            $qb->setFirstResult($offset);
        }

        return $qb->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function isGoalPostAnswerExists(int $userId, int $goalPostId): bool
    {
        return (bool) $this->createQueryBuilder('goalPostAnswer')
            ->andWhere('goalPostAnswer.user = :userId')
            ->andWhere('goalPostAnswer.goalPost = :goalPostId')
            ->setParameter('userId', $userId)
            ->setParameter('goalPostId', $goalPostId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function isExistsNotSeenMessagesByUserId(int $userId): bool
    {
        return (bool) $this->createQueryBuilder('goalPostAnswer')
            ->andWhere('goalPostAnswer.user = :userId')
            ->andWhere('goalPostAnswer.isSeen = false')
            ->setParameter('userId', $userId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @throws ORMException
     */
    public function createOrUpdateGoalPostAnswer(int $userId, int $goalPostId): void
    {
        if ($this->isGoalPostAnswerExists($userId, $goalPostId)) {
            // update
            $this
                ->createQueryBuilder('goalPostAnswer')
                ->update()
                ->set('goalPostAnswer.isSeen', ':isSeen')
                ->setParameter('isSeen', false)
                ->set('goalPostAnswer.updatedAt', ':updatedAt')
                ->setParameter('updatedAt', new \DateTime())
                ->andWhere('goalPostAnswer.user = :userId')
                ->andWhere('goalPostAnswer.goalPost = :goalPostId')
                ->setParameter('userId', $userId)
                ->setParameter('goalPostId', $goalPostId)
                ->getQuery()
                ->execute();
        } else {
            // create
            $entityManager = $this->getEntityManager();
            $user          = $entityManager->getReference(User::class, $userId);
            $goalPost      = $entityManager->getReference(GoalPost::class, $goalPostId);

            $answer = new GoalPostAnswer();
            $answer->setUser($user);
            $answer->setGoalPost($goalPost);
            $answer->setIsSeen(false);
            $answer->setUpdatedAt(new \DateTime()); // если есть

            $entityManager->persist($answer);
            $entityManager->flush();
        }
    }

    public function updateAllGoalPostsIsSeenStatus(int $userId): void
    {
        $this
            ->createQueryBuilder('goalPostAnswer')
            ->update()
            ->set('goalPostAnswer.isSeen', true)
            ->andWhere('goalPostAnswer.user = :userId')
            ->andWhere('goalPostAnswer.isSeen = false')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->execute();
    }
}