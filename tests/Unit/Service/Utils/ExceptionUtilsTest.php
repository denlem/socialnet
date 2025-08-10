<?php
declare(strict_types = 1);

namespace App\Tests\Unit\Service\Utils;

use App\Service\Utils\ExceptionUtils;
use PHPUnit\Framework\TestCase;

final class ExceptionUtilsTest extends TestCase
{
    public function testGetExceptionHashReturnsMd5HexAndChangesEachCall(): void
    {
        $utils = new ExceptionUtils();

        $msg = 'Some error happened';
        $hash1 = $utils->getExceptionHash($msg);
        usleep(1000);
        $hash2 = $utils->getExceptionHash($msg);

        self::assertSame(32, strlen($hash1));
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $hash1);
        self::assertNotSame($hash1, $hash2);
    }
}