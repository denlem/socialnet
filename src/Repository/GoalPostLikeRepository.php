<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\GoalPostLike;
use Doctrine\ORM\EntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\LazyServiceEntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method GoalPostLike|null find($id, $lockMode = null, $lockVersion = null)
 * @method GoalPostLike|null findOneBy(array $criteria, array $orderBy = null)
 * @method GoalPostLike[]    findAll()
 * @method GoalPostLike[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GoalPostLikeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GoalPostLike::class);
    }

    public function getById(int $id): ?GoalPostLike
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function isExistsGoalPostLikeByParams(int $goalPostId, int $userId): bool
    {
        $result = $this
            ->createQueryBuilder('goalPostLike')
            ->select([
                'goalPostLike.id as id',
            ])
            ->andWhere('goalPostLike.goalPost = :goalPostId')
            ->andWhere('goalPostLike.user = :userId')
            ->setParameter('goalPostId', $goalPostId)
            ->setParameter('userId', $userId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }
}
