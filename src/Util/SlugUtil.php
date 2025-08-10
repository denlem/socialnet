<?php
declare(strict_types = 1);

namespace App\Util;

/**
 * Class SlugUtil
 */
class SlugUtil
{
    /**
     * @param string $name
     *
     * @return string
     */
    public static function get(string $name): string
    {
        $name = \mb_strtolower($name);
        $name = \preg_replace(['/\s+/', '/\./', '~/~', '~\\\\~'], '-', $name);
        $name = \preg_replace('/[^a-z0-9-]/', '', $name);
        $name = \preg_replace('/--+/', '-', $name);

        return \trim($name, '-');
    }
}
