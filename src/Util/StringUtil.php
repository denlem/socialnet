<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;

/**
 * Инструменты для работы со строками
 */
final class StringUtil
{
    use PrivateConstructorTrait;

    /**
     * Проверяет, начинается ли строка с $substring
     *
     * @param string $substring
     * @param string $string
     *
     * @return bool
     */
    public static function startsWith(string $substring, string $string): bool
    {
        return 0 === \strpos($string, $substring);
    }

    /**
     * Проверяет, заканчивается ли строка $substring
     *
     * @param string $substring
     * @param string $string
     *
     * @return bool
     */
    public static function endsWith(string $substring, string $string): bool
    {
        return \mb_substr($string, -\strlen($substring)) === $substring;
    }


    /**
     * Clear from "\n" and multiple spaces.
     *
     * @param string $name
     *
     * @return string
     */
    public static function multipleSpacesAndLineBreaksCleaner(string $name): string
    {
        return \preg_replace('!\s+!', ' ', $name);
    }

    /**
     * Extract simple class name from fcqn.
     *
     * @param string $fcqn
     *
     * @return string
     */
    public static function getSimpleClassName(string $fcqn): string
    {
        $short = \strrchr($fcqn, '\\');
        if (!$short) {
            return $fcqn;
        }

        return \substr($short, 1);
    }

    /**
     * Truncates a string
     *
     * @see Twig_Extensions_Extension_Text
     *
     * @param string $value
     * @param int    $length
     * @param bool   $preserve
     * @param string $separator
     *
     * @return string
     */
    public static function truncate(string $value, $length = 30, $preserve = false, $separator = '…'): string
    {
        if (\mb_strlen($value) > $length) {
            if ($preserve) {
                if (false === ($breakpoint = \mb_strpos($value, ' ', $length))) {
                    return $value;
                }

                $length = (int) $breakpoint;
            }

            return \rtrim(\mb_substr($value, 0, $length)) . $separator;
        }

        return $value;
    }

    /**
     * Random string generation
     *
     * @param string $length
     * @param bool   $isLowChars
     *
     * @return string
     */
    public static function generateRandomString($length, $isLowChars = false): string
    {
        $chars  = $isLowChars ? 'abcdefghijklmnopqrstuvwxyz' : 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $return = '';
        for ($eachChar = 0; $eachChar < $length; $eachChar++) {
            $return .= $chars[\random_int(0, \strlen($chars) - 1)];
        }

        return $return;
    }

    /**
     * Trim words
     *
     * @param string $text
     * @param int    $numWords
     * @param null   $more
     *
     * @return mixed
     */
    public static function trimWords(string $text, $numWords = 55, $more = null): string
    {
        if (null === $more) {
            $more = '&hellip;';
        }

        $text = HtmlUtil::stripAllTags($text);

        /*
         * translators: If your word count is based on single characters (e.g. East Asian characters),
         * enter 'characters_excluding_spaces' or 'characters_including_spaces'. Otherwise, enter 'words'.
         * Do not translate into your own language.
         */
        $wordsArray = \preg_split("/[\n\r\t ]+/", $text, $numWords + 1, \PREG_SPLIT_NO_EMPTY);
        $sep = ' ';

        if (\count($wordsArray) > $numWords) {
            \array_pop($wordsArray);
            $text = \implode($sep, $wordsArray);
            $text .= $more;
        } else {
            $text = \implode($sep, $wordsArray);
        }

        return $text;
    }

    /**
     * @param string $content
     *
     * @return string
     */
    public static function quotesReplace(string $content): string
    {
        return \str_replace(['&quot;', '&#039;'], ['"', '\''], $content);
    }

    /**
     * @param string $str
     *
     * @return string
     */
    public static function xmlEncode(string $str): string
    {
        $replace = [
            '&' => '&amp;',
            '>' => '&gt;',
            '<' => '&lt;',
            '"' => '&quot;',
            '\'' => '&apos;',
        ];
        \array_map(static function ($key, $v) use (&$str) {
            \str_replace($key, $v, $str);
        }, \array_keys($replace), $replace);

        return $str;
    }
}
