<?php
declare(strict_types = 1);

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class EnvGuardTest extends KernelTestCase
{
    public function testKernelAndDbAreTest(): void
    {
        self::bootKernel();
        self::assertSame('test', self::$kernel->getEnvironment(), 'Kernel must run in test env');

        $conn = self::getContainer()->get('doctrine')->getConnection();
        $db = $conn->getDatabase();
        self::assertStringContainsString('_test', $db, 'DB name must have _test suffix');
    }
}
