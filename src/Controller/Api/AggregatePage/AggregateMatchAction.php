<?php
declare(strict_types = 1);

namespace App\Controller\Api\AggregatePage;

use App\Responder\AggregatePage\AggregateMatchResponder;
use App\Responder\ExceptionJsonResponder;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class AggregateMatchAction
{
    #[OA\Get(path: '/api/page/match/{match_id}',
        summary: 'Матч - достается матч по id',
        tags: ['Эндпоинты для страниц сайта'],
        parameters: [
            new OA\Parameter(
                'match_id', 'match_id',
                'ID матча',
                'path',
                true,
                false,
                true,
                null,
                null,
                '2857493847'
            ),
        ]
    )]
    #[OA\Response(
        response: '200',
        description: 'Матч - достается матч по id',
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'id', type: 'integer', example: 2857491334),
                    new OA\Property(property: 'name', type: 'string', example: 'Grand final: GG vs Liquid'),
                    new OA\Property(
                        property: 'start_date', type: 'string', example: '2024-07-21T15:15:12Z'
                    ),
                    new OA\Property(property: 'end_date', type: 'string', example: '2024-07-21T18:18:47Z'),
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
                                new OA\Property(property: 'location', type: 'string', example: 'Germany'),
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
                        ],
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
                        ],
                    ),
                    new OA\Property(
                        property: 'games',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 8391552683),
                                new OA\Property(
                                    property: 'start_date', type: 'string', example: '2024-07-21T15:15:12Z'
                                ),
                                new OA\Property(property: 'end_date', type: 'string', example: '2024-07-21T18:18:47Z'),
                                new OA\Property(property: 'finished', type: 'boolean', example: true),
                                new OA\Property(property: 'complete', type: 'boolean', example: true),
                                new OA\Property(property: 'status', type: 'string', example: 'finished'),
                                new OA\Property(property: 'length', type: 'integer', example: 1480),
                                new OA\Property(property: 'position', type: 'integer', example: 1),
                                new OA\Property(property: 'winner_id', type: 'integer', example: 4475173242),
                            ],
                            type: 'object'
                        ),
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
                            new OA\Property(property: 'begin_at', type: 'string', example: '2024-07-15 22:00:00'),
                            new OA\Property(property: 'end_at', type: 'string', example: '2024-07-21 18:18:00'),
                            new OA\Property(property: 'season', type: 'string', example: null),
                            new OA\Property(property: 'slug', type: 'string', example: 'dota-2-riyadh-2024'),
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
                            new OA\Property(property: 'slug', type: 'string', example: 'dota-2-riyadh-2024-playoffs'),
                            new OA\Property(property: 'begin_at', type: 'string', example: '2024-07-15 22:00:00'),
                            new OA\Property(property: 'end_at', type: 'string', example: '2024-07-21 18:18:00'),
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
        )
    )]
    #[Route(
        path: '/match/{matchId}',
        name: 'api_page_match',
        methods: ['GET']
    )]
    public function __invoke(
        int $matchId,
        Request $request,
        AggregateMatchResponder $matchResponder,
        CacheInterface $cache,
        ExceptionJsonResponder $exceptionResponder,
    ): JsonResponse {
        try {
            return new JsonResponse($matchResponder($matchId));

            $nocache     = $request->query->getInt('nc');
            if ($nocache === 1) {
                return new JsonResponse($matchResponder($matchId));
            }

            $key = 'match_' . $matchId;

            $match =  $cache->get($key, function (ItemInterface $item) use ($matchId, $matchResponder) {
                $matchData = $matchResponder($matchId);

                if (!empty($matchData['status']) && \in_array(
                    $matchData['status'],
                    [BaseConstant::MATACH_STATUSES['running'], BaseConstant::MATACH_STATUSES['not_started']],
                    true
                )) {
                    $item->expiresAfter(60);
                }

                return $matchData;
            });

            return new JsonResponse($match);
        } catch (\Throwable $exception) {
            return $exceptionResponder($exception);
        }
    }
}
