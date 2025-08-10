<?php
declare(strict_types = 1);

namespace App\Util;


/**
 * todo: написать описание для класса Image
 */
class ImageUtil
{
    public const REGEX_IMAGES = '/<img(.*?)src=("|\'|)(.*?)("|\'| )(.*?)>/s';

    public static function getBase64(string $extention, string $path): string
    {
        return \sprintf('data:image/%s;base64,%s', $extention, \base64_encode(\file_get_contents($path)));
    }
}
