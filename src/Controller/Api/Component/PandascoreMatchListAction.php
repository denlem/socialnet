<?php
declare(strict_types = 1);

namespace App\Controller\Api\Component;

use App\Responder\Component\PandascoreMatchesResponder;
use App\Responder\ExceptionJsonResponder;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class PandascoreMatchListAction
{
    #[OA\Get(path: '/api/component/matches?tournament_id=&cybergame_id=&team_id=&teams=&limit=&offset=',
        summary: 'Матчи - список матчей с фильтрами(ID турнира, ID кибрспортивной игры, ID команды, ID пары команд, ID игрока) или без фильтров. Можно отправить запрос без параметров, тогда будет список матчей всех подряд из БД в порядке по убыванию даты начала матча. При этом по умолчанию выведется 10 матчей, лимит можно увеличить передав get параметр "limit"',
        tags: ['Эндпоинты с общими данными'],
        parameters: [
            new OA\Parameter(
                'tournament_id', 'tournament_id',
                'ID турнира для которого достаются матчи',
                'query',
                false,
                false,
                true,
                null,
                null,
                '5273942047'
            ),
            new OA\Parameter(
                'videogame_id', 'videogame_id',
                'ID киберспортивной игры для которой достаются матчи. 1 - LoL, 2 - CS2, 3 - Dota 2, 4 - Valorant',
                'query',
                false,
                false,
                true,
                null,
                null,
                '4'
            ),
            new OA\Parameter(
                'status', 'status',
                'Статус матча. Варианты: not_started, running, finished, cancelled',
                'query',
                false,
                false,
                true,
                null,
                null,
                'not_started'
            ),
            new OA\Parameter(
                'team_id', 'team_id',
                'ID команды для которой достаются матчи',
                'query',
                false,
                false,
                true,
                null,
                null,
                '4475172797'
            ),
            new OA\Parameter(
                'player_id', 'player_id',
                'ID игрока для которого достаются матчи',
                'query',
                false,
                false,
                true,
                null,
                null,
                '3254749728'
            ),
            new OA\Parameter(
                'teams', 'teams',
                'ID двух команд черех запятую для которых достаются совместные матчи',
                'query',
                false,
                false,
                true,
                null,
                null,
                '4475172800,4475172797'
            ),
            new OA\Parameter(
                'limit', 'limit',
                'Количество записей на страницу (по умолчанию 10)',
                'query',
                false,
                false,
                true,
                null,
                null,
                '10'
            ),
            new OA\Parameter(
                'offset', 'offset',
                'Номер отображаемой страницы (по умолчанию 0)',
                'query',
                false,
                false,
                true,
                null,
                null,
                '0'
            )
        ])]
    #[OA\Response(response: '200', description: 'Pandascore Матчи')]
    #[Route(
        path: '/matches',
        name: 'api_component_matches',
        methods: ['GET']
    )]
    public function __invoke(
        Request $request,
        PandascoreMatchesResponder $matchesResponder,
        ExceptionJsonResponder $exceptionResponder,
    ): JsonResponse {
        try {
            $status  = $request->query->getString('status', '');
            $videogameId  = $request->query->getInt('videogame_id', 0);
            $tournamentId = $request->query->getInt('tournament_id', 0);
            $teamId       = $request->query->getInt('team_id', 0);
            $teams        = $request->query->getString('teams', '');
            $playerId     = $request->query->getInt('player_id', 0);
            $limit        = $request->query->getInt('limit', 10);
            $offset       = $request->query->getInt('offset', 0);

            return new JsonResponse($matchesResponder($tournamentId, $videogameId, $teamId, $teams, $playerId, $status, $limit, $offset));
        } catch (\Throwable $exception) {
            return $exceptionResponder($exception);
        }
    }
}
