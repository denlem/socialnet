<?php
declare(strict_types = 1);

namespace App\Repository;

use App\Celenator\Domain\DTO\GoalListParamDto;
use App\Constants\GoalsFilterConstant;
use App\Doctrine\Hydration\DtoHydrator;
use App\Domain\DTO\GoalDto;
use App\Entity\Goal;
use App\Entity\GoalStep;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Goal|null find($id, $lockMode = null, $lockVersion = null)
 * @method Goal|null findOneBy(array $criteria, array $orderBy = null)
 * @method Goal[]    findAll()
 * @method Goal[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class GoalRepository extends ServiceEntityRepository
{
    /**
     * BookRepository constructor.
     *
     * @param ManagerRegistry $registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Goal::class);
    }

    /**
     * @param int $id
     *
     * @return null|Goal
     */
    public function getById(int $id): ?Goal
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function getGoalById(int $id): ?Goal
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function getGoalDataById(int $id): ?array
    {
        $result = $this->getBaseBuilder()
            ->andWhere('goal.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getResult();

        return !empty($result) ? $result[0] : null;
    }

    public function getGoalDataByIdAndUserId(int $goalId, int $userId): ?array
    {
        $result = $this->getBaseBuilder()
            ->andWhere('goal.id = :goalId')
            ->andWhere('goal.user = :userId')
            ->setParameter('goalId', $goalId)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getResult();

        return !empty($result) ? $result[0] : null;
    }

    public function isExistsGoalById(int $goalId): bool
    {
        $result = $this
            ->createQueryBuilder('goal')
            ->select([
                'goal.id as id',
            ])
            ->andWhere('goal.id = :goalId')
            ->setParameter('goalId', $goalId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }

    public function isExistsGoalByIdAndUserId(int $goalId, int $userId): bool
    {
        $result = $this
            ->createQueryBuilder('goal')
            ->select([
                'goal.id as id',
            ])
            ->andWhere('goal.user = :userId')
            ->andWhere('goal.id = :goalId')
            ->setParameter('userId', $userId)
            ->setParameter('goalId', $goalId)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return !empty($result);
    }

    public function getGoalsDataByUserId(int $userId): array
    {
        return $this->createQueryBuilder('goal')
            ->select([
                'goal.id as id',
                'goal.title as title',
                'goal.vectorType as vectorType',
            ])
            ->andWhere('goal.user = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('goal.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getUserSubcribedGoalsList(int $userId, int $limit = 10, int $offset = null): array
    {
        $qb = $this->getBaseBuilder()
            ->join('goal.goalsFavorite', 'goalsFavorite')
            ->andWhere('goalsFavorite.isDeleted = false')
            ->andWhere('IDENTITY(goalsFavorite.user) = :userId')
            ->setParameter('userId', $userId);

        $qb->groupBy('goal.id')
            ->orderBy('goal.id', 'DESC');

        if ($offset !== null) {
            $qb->setFirstResult($offset);
        }

        return $qb->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getUserGoalsList(int $userId, int $limit = 10, int $offset = null): array
    {
        $qb = $this->getBaseBuilder();

        $qb->andWhere('goal.user = :userId')
            ->setParameter('userId', $userId);
        $qb->groupBy('goal.id')
            ->orderBy('goal.updatedAt', 'DESC');

        if ($offset !== null) {
            $qb->setFirstResult($offset);
        }

        return $qb->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getUserGoalsIdsByUserId(int $userId): array
    {
        $result = $this
            ->createQueryBuilder('goal')
            ->select([
                'goal.id as id',
            ])
            ->andWhere('goal.user = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getResult();

        return array_column($result, 'id');
    }

    public function getGoalsList(GoalListParamDto $goalListParamDto): array
    {
        $qb = $this->getBaseBuilder();

        $this->createFiltersForGoalListPage($goalListParamDto, $qb);

        // TODO: Временное условие для вывода бага
        $qb->andWhere('goal.isPublished = false');

        $qb->groupBy('goal.id');
        $sortBy = $goalListParamDto->getSortBy();

        if ($sortBy !== null && in_array($sortBy, array_keys(GoalsFilterConstant::SORT_BY))) {
            $qb->orderBy('goal.' . GoalsFilterConstant::SORT_BY[$sortBy], 'DESC');
        } else {
            $qb->orderBy('goal.id', 'DESC');
        }

        if ($goalListParamDto->getOffset() !== null) {
            $qb->setFirstResult($goalListParamDto->getOffset());
        }

        return $qb->setMaxResults($goalListParamDto->getLimit())
            ->getQuery()
            ->getResult();
    }

    /**
     * Создать, необходимые для Для Goal List Page, фильтры в переданном
     * QueryBuilder
     *
     * @param GoalListParamDto $goalListParamDto
     * @param QueryBuilder     $qb
     *
     * @return void
     */
    private function createFiltersForGoalListPage(
        GoalListParamDto $goalListParamDto,
        QueryBuilder $qb
    ): void {
        if (!empty($goalListParamDto->getSearch())) {
            $qb->andWhere('REGEXP(goal.title, :namePattern) = true')
                ->setParameter('namePattern', $goalListParamDto->getSearch());
        }

        if (!empty($goalListParamDto->getGroup())) {
            $qb->andWhere('goal.group = :group')
                ->setParameter('group', $goalListParamDto->getGroup());
        }

        if ($goalListParamDto->getStatus() !== null
            && \in_array(
                $goalListParamDto->getStatus(),
                [
                    Goal::REACHED,
                    Goal::FAILED,
                ],
                true
            )) {
            $qb->andWhere('goal.status = :status')
                ->setParameter('status', $goalListParamDto->getStatus());
        } else {
            $qb->andWhere('goal.status IN (:status)')
                ->setParameter('status', [
                    Goal::IN_PROGRESS,
                    Goal::REACHED,
                    Goal::FAILED,
                ]);
        }
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function getGoalsQuantityWithoutPagination(GoalListParamDto $goalListParamDto): int
    {
        $qb = $this->createQueryBuilder('goal')
            ->select('count(DISTINCT goal.id) as goalQuantity');

        $this->createFiltersForGoalListPage($goalListParamDto, $qb);

        return (int) $qb
            //            ->andWhere(
            //                'goal.isPublished = :isPublished'
            //            )
            //            ->setParameter('isPublished', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function incrementGoalViews(int $goalId): void
    {
        $this
            ->createQueryBuilder('goal')
            ->update()
            ->set('goal.views', 'goal.views + 1')
            ->andWhere('goal.id = :id')
            ->setParameter('id', $goalId)
            ->getQuery()
            ->execute();
    }

    public function updateExpiredGoals(): void
    {
        // «Сегодня, 00:00:00» — граница, после которой цель считается ещё активной
        $todayMidnight = (new \DateTimeImmutable('today'))->setTime(0, 0, 0);

        $this->createQueryBuilder('goal')
            ->update()
            ->set('goal.status', ':status')
            // endDatetime строго меньше полуночи сегодняшнего дня ⇒ дата раньше текущей
            ->andWhere('goal.endDatetime < :todayMidnight')
            ->setParameter('status', Goal::EXPIRED)
            ->setParameter('todayMidnight', $todayMidnight, Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->execute();
    }

    public function incrementGoalCommentsCount(int $goalId): void
    {
        $this
            ->createQueryBuilder('goal')
            ->update()
            ->set('goal.commentsCount', 'goal.commentsCount + 1')
            ->andWhere('goal.id = :id')
            ->setParameter('id', $goalId)
            ->getQuery()
            ->execute();
    }

    public function decrementGoalCommentsCount(int $goalId): void
    {
        $this
            ->createQueryBuilder('goal')
            ->update()
            ->set('goal.commentsCount', 'goal.commentsCount - 1')
            ->andWhere('goal.id = :id')
            ->setParameter('id', $goalId)
            ->getQuery()
            ->execute();
    }

    private function getBaseBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('goal')
            ->select([
                'goal.id as id',
                'goal.title as title',
                'goal.createdAt as createdAt',
                'goal.updatedAt as updatedAt',
                'goal.completionCriteria as completionCriteria',
                'goal.vectorType as vectorType',
                'goal.type as type',
                'goal.description as description',
                'goal.resources as resources',
                'goal.ecologicalCompatibility as ecologicalCompatibility',
                'goal.makeHabitDaysQuantity as makeHabitDaysQuantity',
                'goal.workWeekDays as workWeekDays',
                'goal.dayStart as dayStart',
                'goal.whoCanSee as whoCanSee',
                'goal.whoCanComment as whoCanComment',
                'goal.endDatetime as endDatetime',
                'goal.wordValue as wordValue',
                'goal.status as status',
                'goal.imageUrl as imageUrl',
                'goal.imageMidUrl as imageMidUrl',
                'goal.imageSmallUrl as imageSmallUrl',
                'goal.likesCount as likesCount',
                'goal.isTeamGoal as isTeamGoal',
                'goal.views as views',
                'user.id as userId',
                'user.username as username',
                'user.imageUrl as userImageUrl',
                'user.imageSmallUrl as userImageSmallUrl',
                'goalGroup.id as groupId',
                'goalGroup.name as groupName',
            ])
            ->join('goal.user', 'user')
            ->join('goal.group', 'goalGroup');
    }
}
