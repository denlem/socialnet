<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\GoalPost;
use Doctrine\ORM\EntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\LazyServiceEntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method GoalPost|null find($id, $lockMode = null, $lockVersion = null)
 * @method GoalPost|null findOneBy(array $criteria, array $orderBy = null)
 * @method GoalPost[]    findAll()
 * @method GoalPost[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GoalPostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GoalPost::class);
    }

    public function getGoalPostById(int $id): ?GoalPost
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function getGoalPostByIdAndGoalId(int $id, int $goalId): ?GoalPost
    {
        if (empty($id) || empty($goalId)) {
            return null;
        }

        return $this->findOneBy(['id' => $id, 'goal' => $goalId]);
    }

    public function getGoalPostDataById(int $goalPostId): array
    {
        return $this
            ->createQueryBuilder('goalPost')
            ->select([
                'goalPost.id as id',
                'IDENTITY(goalPost.user) as userId',
                'IDENTITY(goalPost.goal) as goalId',
                'IDENTITY(goal.user) as goalUserId',
                'goal.whoCanComment as whoCanComment',
            ])
            ->join('goalPost.goal', 'goal')
            ->andWhere('goalPost.id = :goalPostId')
            ->setParameter('goalPostId', $goalPostId)
            ->getQuery()
            ->getSingleResult();
    }

    public function getGoalPostsQuantitiesByIds(array $goalsIds): array
    {
        if (empty($goalsIds)) {
            return [];
        }

        $result = $this
            ->createQueryBuilder('goalPost')
            ->select([
                'IDENTITY(goalPost.goal) as goalId',
                'COUNT(DISTINCT goalPost.id) AS goalPostQuantity',
            ])
            ->andWhere('goalPost.goal IN (:goalsIds)')
            ->setParameter('goalsIds', $goalsIds)
            ->groupBy('goalPost.goal')
            ->getQuery()
            ->getResult();

        foreach ($result as $item) {
            $resultByIds[$item['goalId']] = $item['goalPostQuantity'];
        }

        return $resultByIds ?? [];
    }

    public function getLiveGoalPosts(int $limit = 10, int $offset = 0): array
    {
        $qb = $this
            ->createQueryBuilder('goalPost')
            ->select([
                'goalPost.id as id',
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
            ->join('goalPost.user', 'user')
            ->join('goalPost.goal', 'goal')
            ->andWhere('goalPost.isDeleted = false')
            ->orderBy('id', 'DESC');

        $qb->setFirstResult($offset);

        return $qb->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getGoalPostsIdsByGoalsIds(array $goalIds, int $limit = 7, $offset = 0): array
    {
        $qb = $this
            ->createQueryBuilder('goalPost')
            ->select([
                'goalPost.id as id',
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
            ->join('goalPost.user', 'user')
            ->join('goalPost.goal', 'goal')
            ->andWhere('goalPost.goal IN (:goalIds)')
            ->setParameter('goalIds', $goalIds)
            ->orderBy('goalPost.id', 'DESC');

        $qb->setFirstResult($offset);

        return $qb->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getGoalPostsQuantity(int $goalId): int
    {
        $qb = $this->createQueryBuilder('goalPost')
            ->select('count(goalPost.id) as goalQuantity')
            ->andWhere('goalPost.goal = :goalId')
            ->andWhere('goalPost.isDeleted = false')
            ->setParameter('goalId', $goalId);

        return (int) $qb
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getGoalPostsByGoalId(int $goalId, int $limit = 7, $offset = 0): array
    {
        $qb = $this
            ->createQueryBuilder('goalPost')
            ->select([
                'goalPost.id as id',
                'IDENTITY(goalPost.goal) as goalId',
                'IDENTITY(goalPost.user) as userId',
                'goalPost.description as description',
                'goalPost.createdAt as createdAt',
                'goalPost.updatedAt as updatedAt',
                'goalPost.likesCount as likesCount',
                'goalPost.postDayIndex as postDayIndex',
                'user.username as username',
                'user.imageUrl as imageUrl',
                'user.imageSmallUrl as imageSmallUrl',
            ])
            ->join('goalPost.user', 'user')
            ->andWhere('goalPost.goal = :goalId')
            ->andWhere('goalPost.isDeleted = false')
            ->setParameter('goalId', $goalId)
            ->orderBy('id', 'DESC');

        $qb->setFirstResult($offset);

        return $qb->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function isExistsGoalPostByParams(int $goalPostId, int $goalId, int $userId): bool
    {
        $result = $this
            ->createQueryBuilder('goalPost')
            ->select([
                'goalPost.id as id',
            ])
            ->andWhere('goalPost.user = :userId')
            ->andWhere('goalPost.goal = :goalId')
            ->andWhere('goalPost.id = :goalPostId')
            ->andWhere('goalPost.isDeleted = false')
            ->setParameter('userId', $userId)
            ->setParameter('goalId', $goalId)
            ->setParameter('goalPostId', $goalPostId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }

    public function isExistsGoalPostByUserId(int $goalPostId, int $userId): bool
    {
        $result = $this
            ->createQueryBuilder('goalPost')
            ->select([
                'goalPost.id as id',
            ])
            ->andWhere('goalPost.user = :userId')
            ->andWhere('goalPost.id = :goalPostId')
            ->andWhere('goalPost.isDeleted = false')
            ->setParameter('userId', $userId)
            ->setParameter('goalPostId', $goalPostId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }

    public function isExistsGoalPostById(int $goalPostId): bool
    {
        $result = $this
            ->createQueryBuilder('goalPost')
            ->select([
                'goalPost.id as id',
            ])
            ->andWhere('goalPost.id = :goalPostId')
            ->andWhere('goalPost.isDeleted = false')
            ->setParameter('goalPostId', $goalPostId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }

    public function deleteGoalPostById(int $goalPostId): bool
    {
        $this
            ->createQueryBuilder('goalPost')
            ->update()
            ->set('goalPost.isDeleted', ':isDeleted')
            ->andWhere('goalPost.id = :goalPostId')
            ->andWhere('goalPost.isDeleted = false')
            ->setParameter('isDeleted', true)
            ->setParameter('goalPostId', $goalPostId)
            ->getQuery()
            ->execute();

        return true;
    }
}
