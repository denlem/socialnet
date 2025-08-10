<?php
declare(strict_types = 1);

namespace App\Repository;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\LazyServiceEntityRepository;
use App\Entity\GoalGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;


/**
 * @method GoalGroup|null find($id, $lockMode = null, $lockVersion = null)
 * @method GoalGroup|null findOneBy(array $criteria, array $orderBy = null)
 * @method GoalGroup[]    findAll()
 * @method GoalGroup[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GoalGroupRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GoalGroup::class);
    }

    public function getById(int $id): ?GoalGroup
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function getActiveGroupsIds(): array
    {
        $result = $this
            ->createQueryBuilder('goalGroup')
            ->select([
                'goalGroup.id AS id',
            ])
            ->andWhere('goalGroup.isActive = true')
            ->getQuery()
            ->getResult();

        return array_column($result, 'id');
    }

    public function getActiveGroups(): array
    {
        return $this
            ->createQueryBuilder('goalGroup')
            ->select([
                'goalGroup.id AS id',
                'goalGroup.name AS name',
            ])
            ->andWhere('goalGroup.isActive = true')
            ->getQuery()
            ->getResult();

//        return array_column($result, 'id');
    }
}
