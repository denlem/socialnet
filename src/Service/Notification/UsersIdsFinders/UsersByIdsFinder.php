<?php
declare(strict_types = 1);

namespace App\Service\Notification\UsersIdsFinders;

use App\Exception\Notification\UsersIdsFinderException;
use Repository\UserRepository;

/**
 * UsersByIdsFinder
 */
class UsersByIdsFinder implements UsersIdsFinderInterface
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * @throws UsersIdsFinderException
     */
    public function findUsersIds(?array $params = null): array
    {
        if (!\is_array($params) || !\in_array('usersIds', $params, true)) {
            throw new UsersIdsFinderException('Не требуемого параметра usersIds для UsersByIdsFinder');
        }

        return $this->userRepository->getUsersIdsByIds($params['usersIds']);
    }
}
