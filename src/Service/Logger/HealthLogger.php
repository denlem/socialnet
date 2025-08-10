<?php
declare(strict_types = 1);

namespace App\Service\Logger;

use Psr\Log\LoggerInterface;

/**
 * Логирование ошибок
 */
class HealthLogger extends Logger
{
    public function __construct(LoggerInterface $healthLogger)
    {
        $this->logger = $healthLogger;
    }
}