<?php

namespace App\Repository;

use App\Entity\GoalPostGallery;
use Doctrine\ORM\EntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\LazyServiceEntityRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method GoalPostGallery|null find($id, $lockMode = null, $lockVersion = null)
 * @method GoalPostGallery|null findOneBy(array $criteria, array $orderBy = null)
 * @method GoalPostGallery[]    findAll()
 * @method GoalPostGallery[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GoalPostGalleryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GoalPostGallery::class);
    }

    public function getGoalPostsGalleriesByGoalPostsIds(array $goalPostsIds): array
    {
        if (empty($goalPostsIds)) {
            return [];
        }

         $queryResult = $this
            ->createQueryBuilder('goalPostGallery')
            ->select([
                'goalPostGallery.id as id',
                'IDENTITY(goalPostGallery.goalPost) as goalPostId',
                'goalPostGallery.position as position',
                'goalPostGallery.clientAlias as clientAlias',
                'goalPostGallery.imageUrl as imageUrl',
                'goalPostGallery.imageMidUrl as imageMidUrl',
                'goalPostGallery.imageSmallUrl as imageSmallUrl',
            ])
            ->andWhere('goalPostGallery.goalPost IN (:goalPostsIds)')
            ->setParameter('goalPostsIds', $goalPostsIds)
            ->orderBy('goalPostGallery.position', 'ASC')
            ->getQuery()
            ->getResult();

        foreach ($queryResult as $queryResultItem) {
            $result[$queryResultItem['goalPostId']][] = $queryResultItem;
        }

        return $result ?? [];
    }
}