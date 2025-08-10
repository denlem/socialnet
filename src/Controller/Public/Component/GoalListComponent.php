<?php
declare(strict_types = 1);

namespace App\Controller\Public\Component;

use App\Celenator\Domain\DTO\GoalListParamDto;
use App\Repository\GoalFavoriteRepository;
use App\Repository\GoalGroupRepository;
use App\Repository\GoalRepository;
use App\Responder\Public\GoalListResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\SerializerInterface;

class GoalListComponent
{
    #[Route(
        path: '/component/goals',
        name: 'component_goals',
        methods: ['GET']
    )]
    public function __invoke(
        Request $request,
        SerializerInterface $serializer,
        GoalListResponder $goalListResponder,
        GoalRepository $goalRepository,
        GoalGroupRepository $goalGroupRepository,
        GoalFavoriteRepository $goalFavoriteRepository,
        ?UserInterface $user,
    ): JsonResponse {
        if ($user !== null) {
            $usersSubscribedGoalsIds = $goalFavoriteRepository->getGoalsFavoriteIdsByUserId($user->getid());
            $usersGoalsIds           = $goalRepository->getUserGoalsIdsByUserId($user->getid());
        }
        try {
            /** @var GoalListParamDto $goalListParamDto */
            $goalListParamDto = $serializer->denormalize(
                $request->query->all(),
                GoalListParamDto::class,
                'array',
                [AbstractObjectNormalizer::DISABLE_TYPE_ENFORCEMENT => true]
            );

            return new JsonResponse([
                    'goals'                   => $goalListResponder($goalListParamDto),
                    'usersSubscribedGoalsIds' => $usersSubscribedGoalsIds ?? [],
                    'usersGoalsIds'           => $usersGoalsIds ?? [],
                ]
            );
        } catch (\Throwable $exception) {
            return new JsonResponse([
                'goals'                   => [],
                'usersSubscribedGoalsIds' => $usersSubscribedGoalsIds ?? null,
                'usersGoalsIds'           => $usersGoalsIds ?? null,
                'error'                   => 'error'
            ]);
        }
    }
}
