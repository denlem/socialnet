<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;

/**
 * Инструменты для работы с классами.
 */
final class ClassUtil
{
    use PrivateConstructorTrait;

    /**
     * Извлекает сокращённое имя класса из его FCQN.
     *
     * @param string $ns
     *
     * @return string
     */
    public static function getClassNameFromNamespace(string $ns): string
    {
        $short = \strrchr($ns, '\\');
        if (!$short) {
            return $ns;
        }

        return \substr($short, 1);
    }
}
