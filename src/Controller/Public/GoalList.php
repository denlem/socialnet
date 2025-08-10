<?php
declare(strict_types = 1);

namespace App\Controller\Public;

use App\Celenator\Domain\DTO\GoalListParamDto;
use App\Repository\GoalFavoriteRepository;
use App\Repository\GoalGroupRepository;
use App\Repository\GoalRepository;
use App\Responder\Public\GoalListResponder;
use App\Service\ResponseDataCreator\UserResponseCreator;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\SerializerInterface;

class GoalList
{
    #[Route(
        path: '/goals',
        name: 'goals',
        methods: ['GET']
    )]
    #[Template('celenator/main/goals.html.twig')]
    public function __invoke(
        Request $request,
        SerializerInterface $serializer,
        GoalListResponder $goalListResponder,
        GoalRepository $goalRepository,
        GoalGroupRepository $goalGroupRepository,
        GoalFavoriteRepository $goalFavoriteRepository,
        UserResponseCreator $userResponseCreator,
        ?UserInterface $user,
    ): array {
        if ($user !== null) {
            $selfUserData            = $userResponseCreator->getUserBaseData($user);
            $usersSubscribedGoalsIds = $goalFavoriteRepository->getGoalsFavoriteIdsByUserId($user->getid());
            $usersGoalsIds           = $goalRepository->getUserGoalsIdsByUserId($user->getid());
        }
        $activeGroups = $goalGroupRepository->getActiveGroups();
        try {
            /** @var GoalListParamDto $goalListParamDto */
            $goalListParamDto = $serializer->denormalize(
                $request->query->all(),
                GoalListParamDto::class,
                'array',
                [AbstractObjectNormalizer::DISABLE_TYPE_ENFORCEMENT => true]
            );

            if ($goalListParamDto->getLimit() === null) {
                $goalListParamDto->setLimit(7);
            }

            return [
                'goals'                   => $goalListResponder($goalListParamDto),
                'usersGoalsIds'           => $usersGoalsIds ?? [],
                'usersSubscribedGoalsIds' => $usersSubscribedGoalsIds ?? [],
                'activeGroups'            => $activeGroups,
                'search'                  => $goalListParamDto->getSearch(),
                'group'                   => $goalListParamDto->getGroup() ?? 0,
                'sortBy'                  => $goalListParamDto->getSortBy() ?? 0,
                'selfUser'                => $selfUserData ?? null,
            ];
        } catch (\Throwable $exception) {
            return [
                'selfUser'                => $selfUserData ?? null,
                'usersSubscribedGoalsIds' => $usersSubscribedGoalsIds ?? null,
                'usersGoalsIds'           => $usersGoalsIds ?? null,
                'goals'                   => [],
                'activeGroups'            => $activeGroups,
                'search'                  => '',
                'group'                   => 0,
                'sortBy'                  => 0,
                'error'                   => 'error'
            ];
        }
    }
}
