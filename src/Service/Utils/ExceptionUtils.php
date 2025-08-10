<?php
declare(strict_types = 1);

namespace App\Service\Utils;

class ExceptionUtils
{
    public function getExceptionHash(string $exceptionMessage): string
    {
        $md5Str = \sprintf(
            '%s_%s',
            $exceptionMessage,
            microtime(true)
        );

        return md5($md5Str);
    }
}
