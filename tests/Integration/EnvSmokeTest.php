<?php
declare(strict_types = 1);

namespace App\Tests\Integration;

use phpDocumentor\Reflection\Types\Self_;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class EnvSmokeTest extends KernelTestCase
{
    public function testEnvIsTest(): void
    {
        self::bootKernel();
        self::assertSame('test', self::$kernel->getEnvironment());
        self::assertStringContainsString('/var/cache/test', (string) self::$kernel->getCacheDir());
    }

    public function testDoctrineConnectionUsesTestDb(): void
    {
        self::bootKernel();


        $conn = self::getContainer()->get('doctrine')->getConnection();

//        fwrite(STDERR, 'ENV=' . self::$kernel->getEnvironment() . PHP_EOL);
//        fwrite(STDERR, 'URL=' . ($_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? '') . PHP_EOL);
//        fwrite(STDERR, 'PARAMS=' . var_export($conn->getParams(), true) . PHP_EOL);
//        fwrite(STDERR, 'DB=' . $conn->getDatabase() . PHP_EOL);

        // Вариант 1: имя базы
        self::assertSame('socialnet_dev_test', $conn->getDatabase());

        // Вариант 2: параметры соединения
        $params = $conn->getParams();
        self::assertSame('socialnet_dev_test', $params['dbname'] ?? null);
    }

//    public function testDatabaseUrlPointsToTest(): void
//    {
//        $url = $_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? '';
//
//        fwrite(STDERR, "DBURL: $url\n");
//
//        self::assertStringContainsString('_test', (string) $url);
//    }
}