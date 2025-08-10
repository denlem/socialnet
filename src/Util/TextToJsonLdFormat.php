<?php
declare(strict_types = 1);

namespace App\Util;

/**
 * Class TextToJsonLdFormat
 */
final class TextToJsonLdFormat
{
    /**
     * @param string $text
     *
     * @return string
     */
    public static function format(string $text): string
    {
        $text = \html_entity_decode($text);
        $text = \strip_tags($text);
        $text = \preg_replace("~\n+~Um", ' ', $text);

        return \trim($text);
    }
}