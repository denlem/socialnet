<?php
declare(strict_types = 1);

namespace App\Controller\Private\Handler\Chat;

use App\Repository\ChatMessageRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MessageIsSeenUpdateHandlerAction
{
    #[Route(
        path: '/chat_message/is_seen_status/update',
        name: 'private_handler_is_seen_update',
        options: ['expose' => true],
        methods: ['POST'],
    )]
    #[IsGranted('ROLE_USER')]
    public function __invoke(
        Request $request,
        ChatMessageRepository $chatMessageRepository,
        UserInterface $user,
    ): JsonResponse {
        try {
            $userSenderId = $request->request->getInt('uid');
            $chatMessageRepository->updateMessagesIsSeenStatus(
                $userSenderId,
                $user->getId()
            );
        } catch (\Throwable $exception) {
            return $exceptionResponder($exception);
        }

        return new JsonResponse(null, Response::HTTP_CREATED);
    }
}