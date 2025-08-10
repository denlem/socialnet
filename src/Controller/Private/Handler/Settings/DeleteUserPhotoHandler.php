<?php
declare(strict_types = 1);

namespace App\Controller\Private\Handler\Settings;

use App\Exception\ImageUploaderException;
//use App\Responder\Private\Handler\Settings\DeleteUserPhotoResponder;
use App\Responder\Private\Handler\Settings\DeleteUserPhotoResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DeleteUserPhotoHandler
{
    #[Route(
        path: '/private/settings/delete-photo',
        name: 'private_settings_delete-photo',
        methods: ['POST']
    )]
    #[IsGranted('ROLE_USER')]
    public function __invoke(
        Request $request,
        DeleteUserPhotoResponder $deleteUserPhotoResponder,
        UserInterface $user,
    ): JsonResponse {
        try {
            return new JsonResponse($deleteUserPhotoResponder($user), Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return new JsonResponse(['error' => 'error'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
