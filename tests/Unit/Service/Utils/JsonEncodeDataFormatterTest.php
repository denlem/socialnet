<?php
declare(strict_types = 1);

namespace App\Tests\Unit\Service\Utils;

use App\Service\Utils\JsonEncodeDataFormatter;
use PHPUnit\Framework\TestCase;

class JsonEncodeDataFormatterTest extends TestCase
{
    /**
     * @throws \JsonException
     */
    public function testJsonEncodeReturnsValidJsonForSimpleData(): void
    {
        $svc = new JsonEncodeDataFormatter();
        $data = ['a' => 'b', 'n' => 123];
        $json = $svc->jsonEncode($data);

        self::assertIsString($json);
        $decoded = json_decode($json, true);
        self::assertIsArray($decoded);
        self::assertSame($data, $decoded);
    }

    /**
     * @throws \JsonException
     */
    public function testJsonEncodeHandlesSpecialCharsWithoutBreakingJson(): void
    {
        $svc = new JsonEncodeDataFormatter();
        $data = ['text' => "x\r\ny\t'z"];
        $json = $svc->jsonEncode($data);

        $decoded = json_decode($json, true);
        self::assertIsArray($decoded);
        self::assertArrayHasKey('text', $decoded);
        self::assertIsString($decoded['text']);
        self::assertNotEmpty($decoded['text']);
    }

    public function testPostJsonEncodeFormatReplacesControlCharsAndApostrophes(): void
    {
        $svc = new JsonEncodeDataFormatter();
        $in  = "line1\r\nline2\t's";
        $out = $svc->postJsonEncodeFormat($in);

        self::assertSame("line1\\r\\nline2\\t`s", $out);
    }

    public function testStringForDbFormatReplacesQuotesAndControls(): void
    {
        $svc = new JsonEncodeDataFormatter();
        $in  = "a\r\nb\t\"c'd";
        $out = $svc->stringForDBFormat($in);

        self::assertSame("a\\r\\nb\\t``c`d", $out);
    }
}