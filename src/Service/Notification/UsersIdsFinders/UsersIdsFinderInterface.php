<?php
declare(strict_types = 1);

namespace App\Service\Notification\UsersIdsFinders;

/**
 * UsersIdsFinderInterface
 */
interface UsersIdsFinderInterface
{
    /**
     * @return int[]
     */
    public function findUsersIds(?array $params = null): array;
}
