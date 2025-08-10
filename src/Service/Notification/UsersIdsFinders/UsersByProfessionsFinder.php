<?php
declare(strict_types = 1);

namespace App\Service\Notification\UsersIdsFinders;

use App\Exception\Notification\UsersIdsFinderException;
use Repository\CareerRepository;
use Repository\UserRepository;

/**
 * Достает id пользователей по наличию определенной професии
 */
class UsersByProfessionsFinder implements UsersIdsFinderInterface
{
    private UserRepository   $userRepository;

    private CareerRepository $careerRepository;

    public function __construct(UserRepository $userRepository, CareerRepository $careerRepository)
    {
        $this->userRepository   = $userRepository;
        $this->careerRepository = $careerRepository;
    }

    /**
     * @throws UsersIdsFinderException
     */
    public function findUsersIds(?array $params = null): array
    {
        if (!\is_array($params) || !\in_array('professions', $params, true)) {
            throw new UsersIdsFinderException('Не требуемого параметра professions для UsersByProfessionsFinder');
        }

        // Define carrers by current profession
        $careerIds = $this->careerRepository->getCarrersIdsByCurrentProfessions($params['professions']);

        if (empty($careerIds)) {
            throw new UsersIdsFinderException('По заданной профессии нет требуемых карьер');
        }

        return $this->userRepository->getUsersIdsByCarrersIds($careerIds);
    }
}
