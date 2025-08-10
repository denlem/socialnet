<?php
declare(strict_types = 1);

namespace App\Controller\Api\AggregatePage;

use App\Responder\AggregatePage\AggregateMatchesResponder;
use App\Responder\ExceptionJsonResponder;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class AggregateMatchListAction
{
    #[OA\Get(path: '/api/page/matches',
        summary: 'Матчи - список матчей с фильтрами и постраничкой',
        tags: ['Эндпоинты для страниц сайта'],
        parameters: [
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
            ),
            new OA\Parameter(
                'sort', 'sort',
                'Сортировка (по умолчанию asc)',
                'query',
                false,
                false,
                true,
                null,
                null,
                'asc'
            )
        ])]
    #[OA\Response(
        response: '200',
        description: 'Список матчей',
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(
                        property: 'matches',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 2857491334),
                                new OA\Property(property: 'name', type: 'string', example: 'Grand final: GG vs Liquid'),
                                new OA\Property(
                                    property: 'start_date', type: 'string', example: '2024-07-21T15:15:12Z'
                                ),
                                new OA\Property(property: 'end_date', type: 'string', example: '2024-07-21T18:18:47Z'),
                                new OA\Property(property: 'status', type: 'string', example: 'not_started'),
                                new OA\Property(
                                    property: 'opponents',
                                    type: 'array',
                                    items: new OA\Items(
                                        properties: [
                                            new OA\Property(property: 'id', type: 'integer', example: 4475173052),
                                            new OA\Property(property: 'name', type: 'string', example: 'JiJieHao'),
                                            new OA\Property(property: 'acronym', type: 'string', example: 'GG'),
                                            new OA\Property(
                                                property: 'image_url',
                                                type: 'string',
                                                example: 'https://cdn.pandascore.co/images/team/image/126994/160px_ji_jie_hao.png'
                                            ),
                                            new OA\Property(property: 'location', type: 'string', example: ''),
                                        ],
                                        type: 'object'
                                    ),
                                    example: [
                                        [
                                            'id'        => 4475173052,
                                            'name'      => 'JiJieHao',
                                            'acronym'   => 'GG',
                                            'image_url' => 'https://cdn.pandascore.co/images/team/image/126994/160px_ji_jie_hao.png',
                                            'location'  => '',
                                        ],
                                        [
                                            'id'        => 4475173085,
                                            'name'      => 'Team Liquid',
                                            'acronym'   => 'Liquid',
                                            'image_url' => 'https://cdn.pandascore.co/images/team/image/1647/527px_team_liquid_2023_lightmode.png',
                                            'location'  => 'NL',
                                        ],
                                    ]
                                ),
                                new OA\Property(
                                    property: 'results',
                                    type: 'array',
                                    items: new OA\Items(
                                        properties: [
                                            new OA\Property(property: 'score', type: 'integer', example: 2),
                                            new OA\Property(property: 'team_id', type: 'integer', example: 4475173859),
                                        ],
                                        type: 'object'
                                    ),
                                    example: [
                                        [
                                            'score'   => 2,
                                            'team_id' => 4475173859,
                                            'is_win'  => true,
                                        ],
                                        [
                                            'score'   => 0,
                                            'team_id' => 4475173956,
                                            'is_win'  => false,
                                        ],
                                    ]
                                ),
                                new OA\Property(
                                    property: 'league',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 1275449475),
                                        new OA\Property(property: 'name', type: 'string', example: 'Riyadh Masters'),
                                        new OA\Property(property: 'slug', type: 'string', example: 'dota-2-riyadh'),
                                        new OA\Property(
                                            property: 'image_url',
                                            type: 'string',
                                            example: 'https://cdn.pandascore.co/images/league/image/4821/riyadh_masters_lightmode-png'
                                        ),
                                        new OA\Property(property: 'url', type: 'string', example: null),
                                    ],
                                    type: 'object'
                                ),
                                new OA\Property(
                                    property: 'serie',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 7158456538),
                                        new OA\Property(property: 'league_id', type: 'integer', example: 1275449475),
                                        new OA\Property(property: 'full_name', type: 'string', example: '2024'),
                                        new OA\Property(property: 'name', type: 'string', example: ''),
                                        new OA\Property(
                                            property: 'begin_at',
                                            type: 'string',
                                            example: '2024-07-15 22:00:00'
                                        ),
                                        new OA\Property(
                                            property: 'end_at',
                                            type: 'string',
                                            example: '2024-07-21 18:18:00'
                                        ),
                                        new OA\Property(property: 'season', type: 'string', example: null),
                                        new OA\Property(
                                            property: 'slug', type: 'string', example: 'dota-2-riyadh-2024'
                                        ),
                                        new OA\Property(property: 'year', type: 'integer', example: 2024),
                                        new OA\Property(property: 'winner_id', type: 'integer', example: null),
                                    ],
                                    type: 'object'
                                ),
                                new OA\Property(
                                    property: 'tournament',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 5273942196),
                                        new OA\Property(property: 'league_id', type: 'integer', example: 1275449475),
                                        new OA\Property(property: 'serie_id', type: 'integer', example: 7158456538),
                                        new OA\Property(property: 'name', type: 'string', example: 'Playoffs'),
                                        new OA\Property(
                                            property: 'slug',
                                            type: 'string',
                                            example: 'dota-2-riyadh-2024-playoffs'
                                        ),
                                        new OA\Property(
                                            property: 'begin_at',
                                            type: 'string',
                                            example: '2024-07-15 22:00:00'
                                        ),
                                        new OA\Property(
                                            property: 'end_at',
                                            type: 'string',
                                            example: '2024-07-21 18:18:00'
                                        ),
                                        new OA\Property(
                                            property: 'prizepool',
                                            type: 'string',
                                            example: '5000000 United States Dollar'
                                        ),
                                        new OA\Property(property: 'tier', type: 'string', example: 's'),
                                        new OA\Property(property: 'winner_id', type: 'integer', example: 4475173052),
                                    ],
                                    type: 'object'
                                ),
                                new OA\Property(
                                    property: 'winner',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 4475173052),
                                        new OA\Property(property: 'acronym', type: 'string', example: 'GG'),
                                        new OA\Property(
                                            property: 'image_url',
                                            type: 'string',
                                            example: 'https://cdn.pandascore.co/images/team/image/130354/gladiators_2022_allmode.png'
                                        ),
                                        new OA\Property(property: 'location', type: 'string', example: 'Russia'),
                                        new OA\Property(property: 'serie_id', type: 'integer', example: 7158456538),
                                        new OA\Property(property: 'name', type: 'string', example: 'Gaimin Gladiators'),
                                        new OA\Property(property: 'slug', type: 'string', example: 'gladiators-dota-2'),
                                    ],
                                    type: 'object'
                                ),
                                new OA\Property(
                                    property: 'videogame',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 3),
                                        new OA\Property(property: 'name', type: 'string', example: 'Counter-Strike'),
                                        new OA\Property(property: 'slug', type: 'string', example: 'cs-go'),
                                    ],
                                    type: 'object'
                                ),
                            ],
                            type: 'object'
                        )
                    ),
                    new OA\Property(property: 'pages_quantity', type: 'integer', example: 1),
                ],
                type: 'object'
            )
        )
    )]
    #[Route(
        path: '/matches',
        name: 'api_page_matches',
        methods: ['GET']
    )]
    public function __invoke(
        Request $request,
        AggregateMatchesResponder $matchesResponder,
        CacheInterface $cache,
        ExceptionJsonResponder $exceptionResponder,
    ): JsonResponse {
        try {
            if ($nocache === 1) {
                return new JsonResponse($matchesResponder($status, $videogameId, $sort, $limit, $offset));
            }

            $key = 'matches_' . $videogameId . '_' . $limit . '_' . $offset . '_' . $sort . '_' . $status;
            $matches = $cache->get(
                $key,
                function (ItemInterface $item) use ($status, $videogameId, $sort, $limit, $offset, $matchesResponder) {
                    $matchesData = $matchesResponder($status, $videogameId, $sort, $limit, $offset);

                    $item->expiresAfter(180);

                    return $matchesData;
                }
            );

            return new JsonResponse($matches);
        } catch (\Throwable $exception) {
            return $exceptionResponder($exception);
        }
    }
}
