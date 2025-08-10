<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;

/**
 * Common utilities for json manipulation
 */
final class JsonUtil
{
    use PrivateConstructorTrait;

    /**
     * Returns true, if $data is json
     *
     * @param mixed $string
     *
     * @return bool
     */
    public static function isJson($string)
    {
        if ('' === $string) {
            return false;
        }

        /** @noinspection PhpUsageOfSilenceOperatorInspection */
        @\json_decode($string);

        return !((bool) \json_last_error());
    }
}
