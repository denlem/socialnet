<?php
declare(strict_types = 1);

namespace App\Service\Cache;

use App\Responder\AggregatePage\AggregateMatchesResponder;
use Psr\Cache\InvalidArgumentException;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class CacheWarmUpUpdater
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly AggregateMatchesResponder $matchesResponder
    ) {
    }

    /**
     * @throws InvalidArgumentException|\DateMalformedStringException
     */
    public function warmUpCacheData(): void
    {
        // определить набор ЭП которые нужно обойти
        // вызвать в цикле эти url
        // Учитывать что вызов должен быть не чаще 10 раз в секунду
        // usleep(100000);

        $limit          = 10;
        $offset         = 0;
        $futureParams   = [
            'status' => 'not_started,running',
            'sort'   => '',
        ];
        $previousParams = [
            'status' => 'finished',
            'sort'   => 'desc',
        ];
        $videoGames     = [0, 1, 2, 3, 4];
        foreach ($videoGames as $videogameId) {
            $this->refreshCacheData(
                $futureParams['status'],
                $videogameId,
                $futureParams['sort'],
                $limit,
                $offset
            );
            $this->refreshCacheData(
                $previousParams['status'],
                $videogameId,
                $previousParams['sort'],
                $limit,
                $offset
            );
        }


//        $key = 'matches_' . $videogameId . '_' . $limit . '_' . $offset . '_' . $sort . '_' . $status;
//
//        $matchesResponder = $this->matchesResponder;
//
//        $matchesData = $matchesResponder($status, $videogameId, $sort, $limit, $offset);
//        $this->cache->save(
//            $this->cache->getItem($key)
//                ->set($matchesData)
//                ->expiresAfter(180) // Задаем время жизни кеша
//        );
//
//        $matches = $this->cache->get(
//            $key,
//            function (ItemInterface $item) use ($status, $videogameId, $sort, $limit, $offset, $matchesResponder) {
//                $matchesData = $matchesResponder($status, $videogameId, $sort, $limit, $offset);
//
//                $item->expiresAfter(180);
//
//                return $matchesData;
//            }
//        );
//
//        return new JsonResponse($matches);
    }

    /**
     * @throws \DateMalformedStringException
     */
    private function refreshCacheData(
        string $status,
        int $videogameId,
        string $sort,
        int $limit,
        int $offset
    ): void {
        $key = 'matches_' . $videogameId . '_' . $limit . '_' . $offset . '_' . $sort . '_' . $status;
        $matchesData = ($this->matchesResponder)(
            $status,
            $videogameId,
            $sort,
            $limit,
            $offset
        );

        $this->cache->save(
            $this->cache->getItem($key)
                ->set($matchesData)
                ->expiresAfter(180)
        );
    }
}
