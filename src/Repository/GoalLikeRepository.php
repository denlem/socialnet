<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\GoalLike;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method GoalLike|null find($id, $lockMode = null, $lockVersion = null)
 * @method GoalLike|null findOneBy(array $criteria, array $orderBy = null)
 * @method GoalLike[]    findAll()
 * @method GoalLike[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GoalLikeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GoalLike::class);
    }

    public function getById(int $id): ?GoalLike
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function isExistsGoalLikeByParams(int $goalId, int $userId): bool
    {
        $result = $this
            ->createQueryBuilder('goalLike')
            ->select([
                'goalLike.id as id',
            ])
            ->andWhere('goalLike.goal = :goalId')
            ->andWhere('goalLike.user = :userId')
            ->setParameter('goalId', $goalId)
            ->setParameter('userId', $userId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }
}
