<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\GoalPostComment;
use Doctrine\ORM\EntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\LazyServiceEntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method GoalPostComment|null find($id, $lockMode = null, $lockVersion = null)
 * @method GoalPostComment|null findOneBy(array $criteria, array $orderBy = null)
 * @method GoalPostComment[]    findAll()
 * @method GoalPostComment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GoalPostCommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GoalPostComment::class);
    }

    public function getGoalPostCommentById(int $id): ?GoalPostComment
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function isExistsGoalPostCommentById(int $goalPostCommentId): bool
    {
        $result = $this
            ->createQueryBuilder('goalPostComment')
            ->select([
                'goalPostComment.id as id',
            ])
            ->andWhere('goalPostComment.id = :goalPostCommentId')
            ->andWhere('goalPostComment.isDeleted = false')
            ->setParameter('goalPostCommentId', $goalPostCommentId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }

    public function isExistsGoalPostCommentByUserId(int $goalPostCommentId, int $userId): bool
    {
        $result = $this
            ->createQueryBuilder('goalPostComment')
            ->select([
                'goalPostComment.id as id',
            ])
            ->andWhere('goalPostComment.user = :userId')
            ->andWhere('goalPostComment.id = :goalPostCommentId')
            ->andWhere('goalPostComment.isDeleted = false')
            ->setParameter('userId', $userId)
            ->setParameter('goalPostCommentId', $goalPostCommentId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }

    public function deleteGoalPostCommentById(int $goalPostCommentId): bool
    {
        $this
            ->createQueryBuilder('goalPostComment')
            ->update()
            ->set('goalPostComment.isDeleted', ':isDeleted')
            ->andWhere('goalPostComment.id = :goalPostCommentId')
            ->andWhere('goalPostComment.isDeleted = false')
            ->setParameter('isDeleted', true)
            ->setParameter('goalPostCommentId', $goalPostCommentId)
            ->getQuery()
            ->execute();

        return true;
    }

    public function getUserIdsByGoalPostsIds(array $parentGoalPostCommentIds): array
    {
        if (empty($goalPostsIds)) {
            return [];
        }

        $queryResult = $this
            ->createQueryBuilder('goalPostComment')
            ->select([
                'IDENTITY(goalPostComment.user) as userId',
            ])
            ->andWhere('goalPostComment.id IN (:id)')
            ->setParameter('id', $parentGoalPostCommentIds)
            ->getQuery()
            ->getResult();

        return array_column($queryResult, 'userId');
    }

    public function getGoalPostsCommentQuantitiesByGoalsIds(array $goalsIds): array
    {
        if (empty($goalsIds)) {
            return [];
        }

        $result = $this
            ->createQueryBuilder('goalPostComment')
            ->select([
                'goalPostComment.goalId as goalId',
                'COUNT(DISTINCT goalPostComment.id) AS goalPostCommentQuantity',
            ])
            ->andWhere('goalPostComment.goalId IN (:goalsIds)')
            ->setParameter('goalsIds', $goalsIds)
            ->groupBy('goalPostComment.goalId')
            ->getQuery()
            ->getResult();

        foreach ($result as $item) {
            $resultByIds[$item['goalId']] = $item['goalPostCommentQuantity'];
        }

        return $resultByIds ?? [];
    }

    public function getGoalPostsCommentQuantitiesByIds(array $goalPostsIds): array
    {
        if (empty($goalPostsIds)) {
            return [];
        }

        $result = $this
            ->createQueryBuilder('goalPostComment')
            ->select([
                'IDENTITY(goalPostComment.goalPost) as goalPostId',
                'COUNT(DISTINCT goalPostComment.id) AS goalPostCommentsQuantity',
            ])
            ->andWhere('goalPostComment.goalPost IN (:goalPostsIds)')
            ->setParameter('goalPostsIds', $goalPostsIds)
            ->groupBy('goalPostComment.goalPost')
            ->getQuery()
            ->getResult();

        foreach ($result as $item) {
            $resultByIds[$item['goalPostId']] = $item['goalPostCommentsQuantity'];
        }

        return $resultByIds ?? [];
    }

    public function getLastCommentsByGoalPostsIds(array $goalPostsIds, int $limit = 4): array
    {
        if (empty($goalPostsIds)) {
            return [];
        }

        $queryResult = $this
            ->createQueryBuilder('goalPostComment')
            ->select([
                'goalPostComment.id as id',
                'IDENTITY(goalPostComment.goalPost) as goalPostId',
                'IDENTITY(goalPostComment.parentComment) as parentGoalPostComment',
                'goalPostComment.parentUserId as parentUserId',
                'IDENTITY(goalPostComment.user) as userId',
                'goalPostComment.baseCommentId as baseCommentId',
                'goalPostComment.content as content',
                'goalPostComment.createdAt as createdAt',
                'goalPostComment.updatedAt as updatedAt',
                'goalPostComment.likesCount as likesCount',
            ])
            ->andWhere('goalPostComment.goalPost IN (:goalPostsIds)')
            ->andWhere('goalPostComment.isDeleted = false')
            ->setParameter('goalPostsIds', $goalPostsIds)
            ->orderBy('goalPostComment.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $result = [];
        foreach ($queryResult as $queryResultItem) {
            $result[$queryResultItem['goalPostId']][] = $queryResultItem;
        }

        foreach ($result as &$resultItem) {
            $resultItem = array_reverse($resultItem);
        }

        return $result ?? [];
    }
    public function getCommentsUsersIds(int $goalPostId): array
    {
        $queryResult = $this
            ->createQueryBuilder('goalPostComment')
            ->select([
                'IDENTITY(goalPostComment.user) as userId',
            ])
            ->andWhere('goalPostComment.goalPost = :goalPostId')
            ->setParameter('goalPostId', $goalPostId)
            ->groupBy('userId')
            ->getQuery()
            ->getResult();

        return array_column($queryResult, 'userId');
    }

    public function getGoalPostsCommentsByGoalPostsIds(array $goalPostsIds): array
    {
        if (empty($goalPostsIds)) {
            return [];
        }

        $queryResult = $this
            ->createQueryBuilder('goalPostComment')
            ->select([
                'goalPostComment.id as id',
                'IDENTITY(goalPostComment.goalPost) as goalPostId',
                'IDENTITY(goalPostComment.parentComment) as parentGoalPostComment',
                'goalPostComment.parentUserId as parentUserId',
                'IDENTITY(goalPostComment.user) as userId',
                'goalPostComment.baseCommentId as baseCommentId',
                'goalPostComment.content as content',
                'goalPostComment.createdAt as createdAt',
                'goalPostComment.updatedAt as updatedAt',
                'goalPostComment.likesCount as likesCount',
            ])
            ->andWhere('goalPostComment.goalPost IN (:goalPostsIds)')
            ->andWhere('goalPostComment.isDeleted = false')
            ->setParameter('goalPostsIds', $goalPostsIds)
            ->orderBy('goalPostComment.id', 'ASC')
            ->getQuery()
            ->getResult();

        foreach ($queryResult as $queryResultItem) {
            $result[$queryResultItem['goalPostId']][] = $queryResultItem;
        }

        return $result ?? [];
    }
}
