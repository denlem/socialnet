<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

/**
 * Инструменты для работы с файлами и директориями
 */
final class FileUtil
{
    use PrivateConstructorTrait;

    /**
     * Создание директории, если это необходимо
     * Бросает исключение, если это не вышло
     *
     * @param string $path
     * @param string $errorText
     */
    public static function createDirectoryIfNeeded($path, $errorText = 'Could not create directory'): void
    {
        if (!\file_exists($path)) {
            /** @noinspection PhpUsageOfSilenceOperatorInspection */
            if (!@\mkdir($path, 0755, true) || !\is_dir($path)) {
                throw new FileException(\sprintf('%s `%s`', $errorText, $path));
            }
        }
    }

    /**
     * Получение удалённого файла и сохранение локально
     *
     * @param string $imgUrl
     * @param string $uploadPath
     *
     * @return bool
     */
    public static function upload(string $imgUrl, string $uploadPath): bool
    {
        $uploadDirName = \dirname($uploadPath);
        self::createDirectoryIfNeeded($uploadDirName);

        $ch = \curl_init($imgUrl);
        $fp = \fopen($uploadPath, 'wb');
        \curl_setopt($ch, \CURLOPT_FILE, $fp);
        \curl_setopt($ch, \CURLOPT_HEADER, 0);

        $result = \curl_exec($ch);
        \curl_close($ch);
        \fclose($fp);

        return $result;
    }
}
