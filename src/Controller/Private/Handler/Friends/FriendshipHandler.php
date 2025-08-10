<?php
declare(strict_types = 1);

namespace App\Controller\Private\Handler\Friends;

use App\Responder\Private\Handler\Friendship\FriendshipHandlerResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FriendshipHandler
{
    #[Route(
        path: '/friendship/request/{requestedUserId}',
        name: 'private_handler_friendship_request',
        options: ['expose' => true],
        methods: ['POST'],
    )]
    #[IsGranted('ROLE_USER')]
    public function __invoke(
        int $requestedUserId,
        Request $request,
        FriendshipHandlerResponder $friendshipHandlerResponder,
        UserInterface $user,
    ): JsonResponse {
        try {
            $friendshipHandlerResponder->sendFriendRequest($user->getId(), $requestedUserId);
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