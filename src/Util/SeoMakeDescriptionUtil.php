<?php
declare(strict_types = 1);

namespace App\Util;

/**
 * Создание короткого описания для публикации
 */
class SeoMakeDescriptionUtil
{
    /**
     * Выполнение.
     *
     * @param string $text
     *
     * @return string
     */
    public static function execute(string $text): string
    {
        $description = \strip_tags($text);
        $description = \preg_replace('#{{\s?(bets|match|video|rating)\((.*)\)\s?\}\}#i', '', $description);
        $description = StringUtil::truncate($description, 300, true);

        return \trim(\html_entity_decode($description));
    }
}
