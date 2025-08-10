<?php
declare(strict_types = 1);

namespace App\Tests\Unit\Service\Utils;

use App\Service\Utils\DataJsonDecoder;
use PHPUnit\Framework\TestCase;

final class DataJsonDecoderTest extends TestCase
{
    /**
     * @throws \JsonException
     */
    public function testDecodeDataValidJson(): void
    {
        $svc = new DataJsonDecoder();
        $data = ['x' => 1, 'y' => 'test'];
        $json = json_encode($data, JSON_THROW_ON_ERROR);

        $decoded = $svc->decodeData($json);
        self::assertSame($data, $decoded);
    }

    public function testDecodeDataInvalidJsonReturnsErrorString(): void
    {
        $svc = new DataJsonDecoder();
        $invalidJson = "{invalid json}";

        $result = $svc->decodeData($invalidJson);
        self::assertSame(['error' => 'Ошибка декодирования json!'], $result);
    }

    /**
     * @throws \JsonException
     */
    public function testDecodeDataRemovesControlCharsBeforeDecoding(): void
    {
        $svc = new DataJsonDecoder();
        $data = ['key' => 'value'];
        $json = json_encode($data, JSON_THROW_ON_ERROR);
        // Add a control char (ASCII 1) to the string
        $jsonWithCtrl = "\x01" . $json;

        $decoded = $svc->decodeData($jsonWithCtrl);
        self::assertSame($data, $decoded);
    }
}