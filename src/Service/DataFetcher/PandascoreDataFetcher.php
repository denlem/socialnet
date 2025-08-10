<?php
declare(strict_types = 1);

namespace App\Service\DataFetcher;

use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class PandascoreDataFetcher
{
    private const LIMIT_ATTEMPTS = 7;

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly string $pandascoreApiToken,
        private readonly string $pandascoreApiUrl,
    ) {
    }

    /**
     * @throws RedirectionExceptionInterface
     * @throws DecodingExceptionInterface
     * @throws ClientExceptionInterface
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     */
    public function fetch(string $urlPath, array $params = [], int $delay = 3): array
    {
        $i = 0;
        while ($i < self::LIMIT_ATTEMPTS) {
            try {
                $url      = \sprintf('%s%s', $this->pandascoreApiUrl, $urlPath);
                $response = $this->client->request('GET', $url, [
                    'query'       => $params,
                    'headers'     => [
                        'Content-Type' => 'application/json',
                    ],
                    'auth_bearer' => $this->pandascoreApiToken,
                ]);
                $synchronInterruptionForTryCatch = $response->getContent();
                $i = self::LIMIT_ATTEMPTS;
            } catch (\Exception $e) {
                if ($delay > 0) {
                    sleep($delay);
                }
                $i++;
            }
        }

        try {
            return $response->toArray();
        } catch (\Exception $e) {
            throw new PandascoreAPINotAvailableException('Ошибка: Pandascore API не доступно. ' . $e->getMessage());
        }
    }
}
