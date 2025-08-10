<?php
declare(strict_types = 1);

namespace App\Service\Import;

use App\Repository\ImportStatusRepository;
use App\Service\Logger\HealthLogger;
use App\Service\Utils\ExceptionUtils;
use Doctrine\DBAL\Exception;
use Psr\Log\LoggerInterface;

class ImportLogger
{
    private readonly LoggerInterface $logger;

    public function __construct(
        private readonly ImportStatusRepository $importStatusRepository,
        private readonly ExceptionUtils $exceptionUtils,
        HealthLogger $healthLogger
    ) {
        $this->logger = $healthLogger->getLogger();
    }

    /**
     * @throws Exception
     * @throws \JsonException
     */
    public function logImportError(string $name, string $source, \Throwable $exception): void
    {
        $errorHash = $this->exceptionUtils->getExceptionHash($exception->getMessage());

        $this->logger->error($exception->getMessage(), [
            'location'                => __METHOD__,
            'log_level'               => 'error',
            'logMsg'                  => 'importError!',
            'exception'               => $exception,
            'errorMessage'            => $exception->getMessage(),
            'exception_file'          => $exception->getFile(),
            'exception_line'          => $exception->getLine(),
            'exception_traceAsString' => $exception->getTraceAsString(),
            'errorHash'               => $errorHash,
            'code'                    => $exception->getCode(),
        ]);

        $errorData = [
            'date'                    => (new \DateTime())->format('Y-m-d H:i:s'),
            'exception'               => $exception,
            'errorMessage'            => $exception->getMessage(),
            'exception_file'          => $exception->getFile(),
            'exception_line'          => $exception->getLine(),
            'exception_traceAsString' => $exception->getTraceAsString(),
            'errorHash'               => $errorHash,
            'code'                    => $exception->getCode(),
        ];
        $this->importStatusRepository->logImportError(
            $name,
            $source,
            $errorData
        );
    }
}
