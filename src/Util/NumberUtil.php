<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;

/**
 * Class NumberUtil
 */
final class NumberUtil
{
    use PrivateConstructorTrait;

    public const DEFAULT_STARS_COUNT = 5;

    /**
     * Кастомное округление из процентного соотношения для получение очков по звездам
     *
     * @param int $score
     * @param int $stars
     *
     * @return float
     */
    public static function getScoreForStars(int $score, int $stars = self::DEFAULT_STARS_COUNT): float
    {
        $starsScore       = $stars / 100 * $score;
        // Формируем из числа строку необходимого формата для дальнейшего округления (1 символ после запятой)
        $starsScore       = \number_format($starsScore, 1, ',', '');
        [$first, $second] = \explode(',', $starsScore);
        // Если вторая половина числа с плавающей точкой меньше или равна 5 (встроенные функции округления не подходят)
        if ((int) $second <= 5) {
            switch ((int) $second) {
                case 1:
                case 2:
                    $second = null;
                    break;
                case 3:
                case 4:
                case 5:
                    $second = 5;
                    break;
            }
        } else {
            switch ((int) $second) {
                case 6:
                case 7:
                    $second = 5;
                    break;
                case 8:
                case 9:
                    $second = null;
                    ++$first;
                    break;
            }
        }

        if (!$second) {
            return (float) $first;
        }

        return (float) \sprintf('%d.%d', $first, $second);
    }
}
