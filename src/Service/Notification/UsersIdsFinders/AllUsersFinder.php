<?php
declare(strict_types = 1);

namespace App\Service\Notification\UsersIdsFinders;

use Repository\UserRepository;

/**
 * Достает всех активных пользователей
 */
class AllUsersFinder implements UsersIdsFinderInterface
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function findUsersIds(?array $params = null): array
    {
        // TODO: Дописать функционал:
        //  Если количество пользователей больше 100 тысяч, то доставать порциями и возвращать
        //  по 100 тысяч за yield итерацию, либо сразу порциально инсертить в базу, если не влезет по памяти

        return $this->userRepository->getAllActiveUsersIds();
    }
}
