<?php
declare(strict_types = 1);

namespace App\Service\Utils;

class JsonEncodeDataFormatter
{
    public function jsonEncode(array $data): string
    {
        $dataJson = json_encode($data, JSON_THROW_ON_ERROR);

        return $this->postJsonEncodeFormat($dataJson);
    }

    public function preJsonEncodeFormat(string $data): string
    {
        return str_replace(['"', "\r\n", "\t"], ['``', '', ''], $data);
    }

    public function postJsonEncodeFormat(string $data): string
    {
        return str_replace(["\r\n", "\t", "'"], ['\r\n', '\t', '`'], $data);
    }

    public function stringForDBFormat(string $string): string
    {
        return str_replace(["\r\n", "\t", '"', "'"], ['\r\n', '\t', '``', '`'], $string);
    }
}
