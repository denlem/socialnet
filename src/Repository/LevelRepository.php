<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Entity\Level;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Level|null find($id, $lockMode = null, $lockVersion = null)
 * @method Level|null findOneBy(array $criteria, array $orderBy = null)
 * @method Level[]    findAll()
 * @method Level[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class LevelRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Level::class);
    }

    public function getLevelById(int $id): ?Level
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function getLevels(): array
    {
        return $this
            ->createQueryBuilder('level')
            ->select([
                'level.id as id',
                'level.title as title',
                'level.description as description',
                'level.levelPointsValue as levelPointsValue',
                'level.imageMidUrl as imageMidUrl',
                'level.imageSmallUrl as imageSmallUrl',
            ])
            ->orderBy('level.levelPointsValue', 'ASC')
            ->getQuery()
            ->getResult();
    }
}