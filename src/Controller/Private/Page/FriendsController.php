<?php
declare(strict_types = 1);

namespace App\Controller\Private\Page;

use App\Repository\UserRepository;
use App\Responder\Private\Page\FriendsResponder;
use App\Service\Notification\Notificator;
use App\Service\ResponseDataCreator\UserImageUrlCreator;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FriendsController
{
    public const PAGE_HEADER          = 'Друзья';
    public const LIMIT_START_MESSAGES = 30;
    public const PAGE                 = 'friends';

    #[Route(
        path: '/friends/{userId}',
        name: 'private_page_friends_with_user',
        requirements: ['userId' => '\d+'],
        methods: ['GET']
    )]
    #[Route(
        path: '/friends',
        name: 'private_page_friends',
        methods: ['GET']
    )]
    #[IsGranted('ROLE_USER')]
    #[Template('celenator/personal/friends.html.twig')]
    public function __invoke(
        ?int $userId,
        FriendsResponder $friendsResponder,
        UserRepository $userRepository,
        UserResponseCreator $userResponseCreator,
        UserImageUrlCreator $userImageUrlCreator,
        Notificator $notificator,
        UserInterface $user,
    ): array {
        $userId       = (!empty($userId) && $userId !== null) ? $userId : $user->getId();
        $selfUserData = $userResponseCreator->getUserBaseData($user);
        try {
            $friends = $friendsResponder($userId, self::LIMIT_START_MESSAGES);
            foreach ($friends as &$friend) {
                $userImagesData          = $userImageUrlCreator->getUserImages(
                    [
                        'id'            => $friend['userId'],
                        'imageSmallUrl' => $friend['imageSmallUrl'],
                    ]
                );
                $friend['imageSmallUrl'] = $userImagesData['imageSmallUrl'];
            }
            if ($userId !== $user->getId()) {
                $activeUser = $userRepository->getUserById($userId);
                $userData   = $userResponseCreator->getUserBaseData($activeUser);
            } else {
                $userData = $selfUserData;
            }

            return [
                'page'          => self::PAGE,
                'header'        => self::PAGE_HEADER,
                'selfUser'      => $selfUserData,
                'userData'      => $userData,
                'notifications' => $notificator->getUserNotifications($user->getId()),
                'friends'       => $friends,
            ];
        } catch (\Throwable $exception) {
            return [
                'page'          => self::PAGE,
                'header'        => self::PAGE_HEADER,
                'selfUser'      => $selfUserData,
                'userData'      => $userData,
                'notifications' => $notificator->getUserNotifications($user->getId()),
                'friends'       => [],
            ];
        }
    }
}
