<?php
declare(strict_types = 1);

namespace App\Util;

/**
 * Class HashNameUtil
 */
class HashNameUtil
{
    /**
     * @param string $name
     *
     * @return string
     */
    public static function get(string $name): string
    {
        return \preg_replace('/[^a-z0-9]/', '', \mb_strtolower($name));
    }
}
