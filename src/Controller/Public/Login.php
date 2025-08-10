<?php
declare(strict_types = 1);

namespace App\Controller\Public;

use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

class Login extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    #[Template('celenator/main/login.html.twig')]
    public function __invoke(AuthenticationUtils $authenticationUtils): array
    {
        try {
            // get the login error if there is one
            $error = $authenticationUtils->getLastAuthenticationError();

            // last username entered by the user
            $lastUsername = $authenticationUtils->getLastUsername();

            return [
                'last_username' => $lastUsername,
                'error'         => $error,
            ];
        } catch (\Throwable $exception) {
            return ['error' => 'Invalid username or password'];
        }
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException(
            'This method can be blank - it will be intercepted by the logout key on your firewall.'
        );
    }
}
