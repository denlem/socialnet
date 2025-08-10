<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\GoalPostCommentLike;
use Doctrine\ORM\EntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\LazyServiceEntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method GoalPostCommentLike|null find($id, $lockMode = null, $lockVersion = null)
 * @method GoalPostCommentLike|null findOneBy(array $criteria, array $orderBy = null)
 * @method GoalPostCommentLike[]    findAll()
 * @method GoalPostCommentLike[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GoalPostCommentLikeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GoalPostCommentLike::class);
    }

    public function getById(int $id): ?GoalPostCommentLike
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function isExistsGoalPostCommentLikeByParams(int $goalPostCommentId, int $userId): bool
    {
        $result = $this
            ->createQueryBuilder('goalPostCommentLike')
            ->select([
                'goalPostCommentLike.id as id',
            ])
            ->andWhere('goalPostCommentLike.goalPostComment = :goalPostCommentId')
            ->andWhere('goalPostCommentLike.user = :userId')
            ->setParameter('goalPostCommentId', $goalPostCommentId)
            ->setParameter('userId', $userId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }
}
