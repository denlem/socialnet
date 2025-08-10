<?php
declare(strict_types = 1);

namespace App\Controller\Public;

use App\Responder\Public\UsersResponder;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class Users
{
    public const PAGE_HEADER = 'Люди';
    public const PAGE        = 'users';

    #[Route(
        path: '/users',
        name: 'users',
        methods: ['GET']
    )]
    #[IsGranted('ROLE_USER')]
    #[Template('celenator/main/users.html.twig')]
    public function __invoke(
        Request $request,
        UsersResponder $usersResponder,
        UserResponseCreator $userResponseCreator,
        ?UserInterface $user,
    ): array {
        if ($user !== null) {
            $selfUserData = $userResponseCreator->getUserBaseData($user);
        }
        try {
            return [
                'page'     => self::PAGE,
                'header'   => self::PAGE_HEADER,
                'users'    => $usersResponder(),
                'selfUser' => $selfUserData ?? null,
            ];
        } catch (\Throwable $exception) {
            return [
                'page'     => self::PAGE,
                'header'   => self::PAGE_HEADER,
                'users'    => [],
                'selfUser' => $selfUserData ?? null,
                'error'    => 'error'
            ];
        }
    }
}
