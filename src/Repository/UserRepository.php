<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use WernerDweight\Canonicalizer\Canonicalizer;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function getUserById(int $id): ?User
    {
        if (empty($id)) {
            return null;
        }

        return $this->find($id);
    }

    public function getSettingsById(int $userId): ?array
    {
        $parameters = new ArrayCollection(
            [
                new Parameter('userId', $userId),
            ],
        );

        return $this
            ->createQueryBuilder('user')
            ->select([
                'user.id AS id',
                'user.username AS username',
                'user.email AS email',
                'user.isVerified AS isVerified',
                'user.imageUrl AS imageUrl',
                'user.imageSmallUrl AS imageSmallUrl',
            ])
            ->andWhere('user.id = :userId')
            ->setParameters($parameters)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function isUniqueEmail(string $email): bool
    {
        $result = $this
            ->createQueryBuilder('user')
            ->select([
                'user.id AS id',
            ])
            ->andWhere('user.email = :email')
            ->setParameter('email', $email)
            ->getQuery()
            ->getScalarResult();

        return empty($result);
    }

    public function isUniqueEmailByUserId(int $userId, string $email): bool
    {
        $parameters = new ArrayCollection(
            [
                new Parameter('userId', $userId),
                new Parameter('email', $email),
            ],
        );

        $result = $this
            ->createQueryBuilder('user')
            ->select([
                'user.id AS id',
            ])
            ->andWhere('user.id != :userId')
            ->andWhere('user.email = :email')
            ->setParameters($parameters)
            ->getQuery()
            ->getScalarResult();

        return empty($result);
    }

    public function isUniqueUserName(string $username): bool
    {
        $result = $this
            ->createQueryBuilder('user')
            ->select([
                'user.id AS id',
            ])
            ->andWhere('user.username = :username')
            ->setParameter('username', $username)
            ->getQuery()
            ->getScalarResult();

        return empty($result);
    }

    public function isUniqueUserNameByuserId(int $userId, string $username): bool
    {
        $parameters = new ArrayCollection(
            [
                new Parameter('userId', $userId),
                new Parameter('username', $username),
            ],
        );

        $result = $this
            ->createQueryBuilder('user')
            ->select([
                'user.id AS id',
            ])
            ->andWhere('user.id != :userId')
            ->andWhere('user.username = :username')
            ->setParameters($parameters)
            ->getQuery()
            ->getScalarResult();

        return empty($result);
    }

    public function getBestUsers(): array
    {
        $queryResult = $this
            ->createQueryBuilder('user')
            ->select([
                'user.id as id',
                'user.username as username',
                'user.imageUrl as imageUrl',
                'user.imageSmallUrl as imageSmallUrl',
                'user.levelPoints as levelPoints',
            ])
            ->orderBy('user.levelPoints', 'DESC')
            ->setMaxResults(100)
            ->getQuery()
            ->getResult();

        foreach ($queryResult as $queryResultItem) {
            $result[$queryResultItem['id']] = $queryResultItem;
        }

        return $result ?? [];
    }

    public function getUsersByIds(array $goalPostsIds): array
    {
        if (empty($goalPostsIds)) {
            return [];
        }

        $queryResult = $this
            ->createQueryBuilder('user')
            ->select([
                'user.id as id',
                'user.username as username',
                'user.imageUrl as imageUrl',
                'user.imageSmallUrl as imageSmallUrl',
            ])
            ->andWhere('user.id IN (:goalPostsIds)')
            ->setParameter('goalPostsIds', $goalPostsIds)
            ->getQuery()
            ->getResult();

        foreach ($queryResult as $queryResultItem) {
            $result[$queryResultItem['id']] = $queryResultItem;
        }

        return $result ?? [];
    }
}
