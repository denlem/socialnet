<?php
declare(strict_types = 1);

namespace App\Controller\Private\Handler\Settings;

use App\Constants\ActionConstant;
use App\Exception\ImageUploaderException;
use App\Exception\InitParamsException;
use App\Exception\ValidatorException;
use App\Responder\Private\Handler\Settings\SettingsHandlerResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class SettingsHandler
{
    #[Route(
        path: '/private/settings/save',
        name: 'private_settings_save',
        methods: ['POST']
    )]
    #[IsGranted('ROLE_USER')]
    public function __invoke(
        Request $request,
        SettingsHandlerResponder $settingsHandlerResponder,
        UserInterface $user,
    ): JsonResponse {
        try {
            if ($request->getContent()) {
                $jsonDecode = \json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            }
            if (empty($jsonDecode)) {
                throw new InitParamsException(ActionConstant::CONTENT_PARAM_ERROR_MESSAGE);
            }

            return new JsonResponse($settingsHandlerResponder($jsonDecode, $user), Response::HTTP_CREATED);
        } catch (ImageUploaderException|ValidatorException $exception) {
            return new JsonResponse(['error' => 'error', 'message' => $exception->getMessage()], Response::HTTP_OK);
        } catch (\Throwable $exception) {
            return new JsonResponse(['error' => 'error'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
