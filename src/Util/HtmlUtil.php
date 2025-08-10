<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;

/**
 * Class HtmlUtil
 */
final class HtmlUtil
{
    use PrivateConstructorTrait;

    private const COMMENTS =
        '!'           // Start of comment, after the <.
        . '(?:'         // Unroll the loop: Consume everything until --> is found.
        .     '-(?!->)' // Dash not followed by end of comment.
        .     '[^\-]*+' // Consume non-dashes.
        . ')*+'         // Loop possessively.
        . '(?:-->)?';   // End of comment. If not found, match all input.

    private const CDATA =
        '!\[CDATA\['  // Start of comment, after the <.
        . '[^\]]*+'     // Consume non-].
        . '(?:'         // Unroll the loop: Consume everything until ]]> is found.
        .     '](?!]>)' // One ] not followed by end of comment.
        .     '[^\]]*+' // Consume non-].
        . ')*+'         // Loop possessively.
        . '(?:]]>)?';   // End of comment. If not found, match all input.

    private const ESCAPED =
        '(?='           // Is the element escaped?
        .    '!--'
        . '|'
        .    '!\[CDATA\['
        . ')'
        . '(?(?=!-)'      // If yes, which type?
        .     self::COMMENTS
        . '|'
        .     self::CDATA
        . ')';

    private const REGEX =
        '/('              // Capture the entire match.
        .     '<'           // Find start of element.
        .     '(?'          // Conditional expression follows.
        .         self::ESCAPED  // Find end of escaped element.
        .     '|'           // ... else ...
        .         '[^>]*>?' // Find end of normal element.
        .     ')'
        . ')/';

    /**
     * Replace characters or phrases within HTML elements only.
     *
     * @see https://developer.wordpress.org/reference/functions/wp_replace_in_html_tags/
     *
     * @param string $haystack     The text which has to be formatted.
     * @param array  $replacePairs In the form array('from' => 'to', ...).
     *
     * @return string The formatted text.
     */
    public static function replaceInHtmlTags($haystack, $replacePairs)
    {
        // Find all elements.
        $textarr = \preg_split(self::REGEX, $haystack, -1, PREG_SPLIT_DELIM_CAPTURE);
        $changed = false;

        // Optimize when searching for one item.
        if (1 === \count($replacePairs)) {
            // Extract $needle and $replace.
            [$needle, $replace] = ArrayUtil::firstPair($replacePairs);

            // Loop through delimiters (elements) only.
            for ($i = 1, $c = \count($textarr); $i < $c; $i += 2) {
                if (false !== \strpos($textarr[$i], $needle)) {
                    $textarr[$i] = \str_replace($needle, $replace, $textarr[$i]);
                    $changed = true;
                }
            }
        } else {
            // Extract all $needles.
            $needles = \array_keys($replacePairs);

            // Loop through delimiters (elements) only.
            for ($i = 1, $c = \count($textarr); $i < $c; $i += 2) {
                foreach ($needles as $needle) {
                    if (false !== \strpos($textarr[$i], $needle)) {
                        $textarr[$i] = \strtr($textarr[$i], $replacePairs);
                        $changed = true;
                        // After one strtr() break out of the foreach loop and look at next element.
                        break;
                    }
                }
            }
        }

        if ($changed) {
            $haystack = \implode($textarr);
        }

        return $haystack;
    }

    /**
     * Strip all tags
     *
     * @param string $string
     * @param bool   $removeBreaks
     *
     * @return string
     */
    public static function stripAllTags(string $string, bool $removeBreaks = false): string
    {
        $string = \preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', $string);
        $string = \strip_tags($string);

        if ($removeBreaks) {
            $string = \preg_replace('/[\r\n\t ]+/', ' ', $string);
        }

        return \trim($string);
    }
}
