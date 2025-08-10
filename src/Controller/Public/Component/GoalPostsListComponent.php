<?php
declare(strict_types = 1);

namespace App\Controller\Public\Component;

use App\Responder\Public\GoalPostsListResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;

class GoalPostsListComponent
{
    #[Route(
        path: '/component/goal_posts/{goalId}',
        name: 'component_goal_posts',
        methods: ['GET']
    )]
    public function __invoke(
        Request $request,
        int $goalId,
        GoalPostsListResponder $goalPostsListResponder,
        ?UserInterface $user,
    ): JsonResponse {
        try {
            $limit  = $request->query->getInt('limit', 3);
            $offset = $request->query->getInt('offset');

            return new JsonResponse(['goalPosts' => $goalPostsListResponder($goalId, $limit, $offset)]);
        } catch (\Throwable $exception) {
            return new JsonResponse([
                'goalPosts' => [],
                'error'     => 'error'
            ]);
        }
    }
}
