<?php
declare(strict_types = 1);

namespace App\Controller\Private\Page;

use App\Repository\GoalRepository;
use App\Repository\UserRepository;
use App\Responder\Private\Page\UserGoalsResponder;
use App\Service\Notification\Notificator;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class Vector
{
    public const PAGE_HEADER = 'Вектор целей';
    public const PAGE        = 'vector';

    #[Route(
        path: '/vector/{userId}',
        name: 'private_vector_with_user',
        methods: ['GET']
    )]
    #[Route(
        path: '/vector',
        name: 'private_vector',
        methods: ['GET']
    )]
    #[IsGranted('ROLE_USER')]
    #[Template('celenator/personal/vector.html.twig')]
    public function __invoke(
        ?int $userId,
        GoalRepository $goalRepository,
        Notificator $notificator,
        UserGoalsResponder $userGoalsResponder,
        UserRepository $userRepository,
        UserResponseCreator $userResponseCreator,
        UserInterface $user,
    ): array {
        $userId = (!empty($userId) && $userId !== null) ? $userId : $user->getId();

        try {
            $selfUserData = $userResponseCreator->getUserBaseData($user);
            if ($userId !== $user->getId()) {
                $selectedUser = $userRepository->getUserById($userId);
                $userData     = $userResponseCreator->getUserBaseData($selectedUser);
            } else {
                $userData = $selfUserData;
            }
            $goalsList   = $goalRepository->getGoalsDataByUserId($userId);
            $goalsVector = $this->buildVectorMatrix($goalsList);

            return [
                'page'        => self::PAGE,
                'header'      => self::PAGE_HEADER,
                'goalsVector' => $goalsVector,
                'selfUser'    => $selfUserData,
                'userData'    => $userData,
                'notifications' => $notificator->getUserNotifications($user->getId()),
            ];
        } catch (\Throwable $exception) {
            return [
                'page'     => self::PAGE,
                'header'   => self::PAGE_HEADER,
                'selfUser' => $selfUserData,
                'userData' => $userData,
                'notifications' => $notificator->getUserNotifications($user->getId()),
                'error'    => 'error'
            ];
        }
    }

    function buildVectorMatrix(array $input): array
    {
        $groups = [
            1 => [],
            2 => [],
            3 => [],
        ];

        foreach ($input as $item) {
            if (!isset($item['vectorType']) || !in_array($item['vectorType'], [1, 2, 3])) {
                continue;
            }
            $groups[$item['vectorType']][] = $item;
        }

        $result = [];

        do {
            $row = [];
            foreach ([1, 2, 3] as $type) {
                $row[] = !empty($groups[$type]) ? array_shift($groups[$type]) : [];
            }

            if (!empty(array_filter($row))) {
                $result[] = $row;
            }
        } while (!empty($groups[1]) || !empty($groups[2]) || !empty($groups[3]));

        return $result;
    }
}
