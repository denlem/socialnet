<?php
declare(strict_types = 1);

namespace App\Controller\Private\Page;

use App\Repository\UserRepository;
use App\Responder\Private\Page\SubscriptionsResponder;
use App\Service\Notification\Notificator;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class Subscriptions
{
    public const PAGE_HEADER = 'Подписки';
    public const PAGE        = 'subscriptions';

    #[Route(
        path: '/subscriptions/{userId}',
        name: 'private_subscriptions_with_user',
        methods: ['GET']
    )]
    #[Route(
        path: '/subscriptions',
        name: 'private_subscriptions',
        methods: ['GET']
    )]
    #[IsGranted('ROLE_USER')]
    #[Template('celenator/personal/subscriptions.html.twig')]
    public function __invoke(
        ?int $userId,
        SubscriptionsResponder $subscriptionsResponder,
        Notificator $notificator,
        UserRepository $userRepository,
        UserResponseCreator $userResponseCreator,
        UserInterface $user,
    ): array {
        $userId       = (!empty($userId) && $userId !== null) ? $userId : $user->getId();
        $selfUserData = $userResponseCreator->getUserBaseData($user);
        try {
            $subscriptions = $subscriptionsResponder($userId);
            if (!empty($subscriptions) && $userId !== $user->getId()) {
                $activeUser = $userRepository->getUserById($userId);
                $userData   = $userResponseCreator->getUserBaseData($activeUser);
            } else {
                $userData = $selfUserData;
            }

            return [
                'page'          => self::PAGE,
                'header'        => self::PAGE_HEADER,
                'goals'         => $subscriptions,
                'selfUser'      => $selfUserData,
                'userData'      => $userData,
                'notifications' => $notificator->getUserNotifications($user->getId()),
            ];
        } catch (\Throwable $exception) {
            return [
                'page'          => self::PAGE,
                'header'        => self::PAGE_HEADER,
                'selfUser'      => $selfUserData,
                'userData'      => $userData,
                'notifications' => $notificator->getUserNotifications($user->getId()),
                'goals'         => [],
                'error'         => 'error'
            ];
        }
    }
}
