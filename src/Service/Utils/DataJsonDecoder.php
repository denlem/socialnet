<?php
declare(strict_types = 1);

namespace App\Service\Utils;

class DataJsonDecoder
{
    public function decodeData(string $data): array
    {
        try {
            $data = preg_replace('/[[:cntrl:]]/', '', $data);
            $data = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Exception $exception) {
            $data = ['error' => 'Ошибка декодирования json!'];
        }

        return $data;
    }
}
