<?php
declare(strict_types = 1);

namespace App\Service\Notification\UsersIdsFinders;

use App\Exception\Notification\UsersIdsFinderException;
use Repository\UserRepository;

/**
 * UsersByCareersFinder
 */
class UsersByCareersFinder implements UsersIdsFinderInterface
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
        if (!\is_array($params) || !\in_array('careers', $params, true)) {
            throw new UsersIdsFinderException('Не требуемого параметра careers для UsersByCareersFinder');
        }

        return $this->userRepository->getUsersIdsByCarrersIds($params['careers']);
    }
}
