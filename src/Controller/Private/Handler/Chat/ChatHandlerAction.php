<?php
declare(strict_types = 1);

namespace App\Controller\Private\Handler\Chat;

use App\Responder\Private\Handler\Chat\ChatMessageHandlerResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ChatHandlerAction
{
    #[Route(
        path: '/chat_message/send',
        name: 'private_handler_chat_send_message',
        options: ['expose' => true],
        methods: ['POST'],
    )]
    #[IsGranted('ROLE_USER')]
    public function __invoke(
        Request $request,
        ChatMessageHandlerResponder $chatMessageResponder,
        UserInterface $user,
    ): JsonResponse {
        try {
            $content = $request->request->get('content');
            $userRecipientId = $request->request->getInt('uid');

            $chatMessageResponder->addMessage($content, $userRecipientId, $user->getId());
        } catch (\Throwable $exception) {
            return new JsonResponse(
                [
                    'error'   => 'error',
                    'message' => $exception->getMessage(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

        return new JsonResponse(['success'=> 'ok'], Response::HTTP_CREATED);
    }
}