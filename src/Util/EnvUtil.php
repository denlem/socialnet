<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;

/**
 * Инструменты для работы с symfony окружениями
 */
final class EnvUtil
{
    use PrivateConstructorTrait;

    /**
     * Возвращает true, если окружение панели админстрирования
     *
     * @param string $env
     *
     * @return bool
     */
    public static function isAdmin(string $env): bool
    {
        return StringUtil::startsWith('admin_', $env);
    }

    /**
     * Определение окружения разработчика
     *
     * @param string $env
     *
     * @return bool
     */
    public static function isDev(string $env): bool
    {
        return 'dev' === $env || 'admin_dev' === $env;
    }

    /**
     * Определение тестового окружения
     *
     * @param string $env
     *
     * @return bool
     */
    public static function isTest(string $env): bool
    {
        return 'test' === $env || 'admin_test' === $env;
    }

    /**
     * Определение тестового окружения
     *
     * @param string $env
     *
     * @return bool
     */
    public static function isProd(string $env): bool
    {
        return 'prod' === $env || 'admin_prod' === $env;
    }

    /**
     * Определение окружения командной строки
     *
     * @param string $env
     *
     * @return bool
     */
    public static function isCli(string $env): bool
    {
        return StringUtil::startsWith('cli_', $env);
    }
}
