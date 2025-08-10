<?php
declare(strict_types = 1);

namespace App\Controller\Private\Handler\Settings;

use App\Exception\ImageUploaderException;
use App\Responder\Private\Handler\Settings\UploadUserPhotoResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class UploadUserPhotoHandler
{
    #[Route(
        path: '/private/settings/upload-photo',
        name: 'private_settings_upload-photo',
        methods: ['POST']
    )]
    #[IsGranted('ROLE_USER')]
    public function __invoke(
        Request $request,
        UploadUserPhotoResponder $uploadUserPhotoResponder,
        UserInterface $user,
    ): JsonResponse {
        try {
            return new JsonResponse($uploadUserPhotoResponder($user), Response::HTTP_CREATED);
        } catch (ImageUploaderException $exception) {
            return new JsonResponse(['error' => 'error', 'message' => $exception->getMessage()], Response::HTTP_OK);
        } catch (\Throwable $exception) {
            return new JsonResponse(['error' => 'error'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
