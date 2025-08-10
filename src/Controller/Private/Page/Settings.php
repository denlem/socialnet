<?php
declare(strict_types = 1);

namespace App\Controller\Private\Page;

use App\Constants\ImagesConstant;
use App\Responder\Private\Page\SettingsResponder;
use App\Service\Notification\Notificator;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class Settings
{
    public const PAGE_HEADER = 'Настройки';
    public const PAGE        = 'settings';

    #[Route(
        path: '/settings',
        name: 'settings',
        methods: ['GET']
    )]
    #[IsGranted('ROLE_USER')]
    #[Template('celenator/personal/settings.html.twig')]
    public function __invoke(
        SettingsResponder $settingsHandlerResponder,
        UserResponseCreator $userResponseCreator,
        Notificator $notificator,
        UserInterface $user,
    ): array {
        $selfUserData = $userResponseCreator->getUserBaseData($user);
        try {
            $settings = $settingsHandlerResponder($user);

            return [
                'page'            => self::PAGE,
                'selfUser'        => $selfUserData,
                'userData'        => $selfUserData,
                'header'          => self::PAGE_HEADER,
                'notifications'   => $notificator->getUserNotifications($user->getId()),
                'settings'        => $settings,
                'controlElements' => ['noImageUrl' => ImagesConstant::NO_IMAGE]
            ];
        } catch (\Throwable $exception) {
            return [
                'page'          => self::PAGE,
                'selfUser'      => $selfUserData,
                'userData'      => $selfUserData,
                'header'        => self::PAGE_HEADER,
                'notifications' => $notificator->getUserNotifications($user->getId()),
                'settings'      => [],
                'error'         => 'error'
            ];
        }
    }
}
