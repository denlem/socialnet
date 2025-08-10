<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;

/**
 * Class HttpExceptionUtil
 */
class HttpExceptionUtil
{
    use PrivateConstructorTrait;

    /**
     * Extracts error message from symfony exception error
     *
     * @param string $rawHtml
     *
     * @return string
     */
    public static function extractErrorFromRawHtml(string $rawHtml): ?string
    {
        if (1 >= \preg_match('/<pre class="stacktrace">(.*\n.*\n.*\n.*)/m', $rawHtml, $matches)) {
            $errorMsg = $matches[1];

            return \strtr($errorMsg, [
                "\n" => '',
                '  at' => ' →'
            ]);
        }

        return null;
    }
}
