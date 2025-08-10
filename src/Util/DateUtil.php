<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;

/**
 * Инструменты для работы с датами
 */
final class DateUtil
{
    use PrivateConstructorTrait;

    /**
     * Создание даты из текстовой строки.
     *
     * @param string|null $text
     * @param string      $format
     *
     * @todo: check exception
     *
     * @return \DateTime
     *
     * @throws \Exception
     */
    public static function createDate($text = null, string $format = 'Y-m-d'): \DateTime
    {
        if ($text instanceof \DateTime) {
            return $text;
        }

        if (!\is_string($text) && null !== $text) {
            throw new \InvalidArgumentException('$text must be string, \DateTime or null');
        }

        if (!$text || !($date = \DateTime::createFromFormat($format, $text))) {
            return new \DateTime();
        }

        return $date;
    }

    /**
     * Convert given date string into a different format.
     *
     * @param string $format
     * @param mixed  $date
     *
     * @return bool|false|int|string
     */
    public static function mysql2date(string $format, \DateTime $date)
    {
        $date = $date->format('d.m.Y H:i:s');

        if ('G' === $format) {
            return \strtotime($date . ' +0000');
        }

        $i = \strtotime($date);

        if ('U' === $format) {
            return $i;
        }

        return \date($format, $i);
    }

    /**
     * Check if number of days is nearest
     *
     * @param int $current
     * @param int $checked
     * @param int $type
     *
     * @return bool
     */
    public static function isDayNearest(int $current, int $checked, int $type = 0): bool
    {
        if ($current > 0) {
            return $current < $checked;
        }

        switch ($type) {
            case 0:
                return $current > $checked;
            case 1:
                return $current < $checked;
        }

        return false;
    }

    /**
     * Конвертируем милисекунды в H:i:s
     *
     * @see https://stackoverflow.com/questions/6468127/microtime-to-seconds-or-hours-or-min-conversion?rq=1
     *
     * @param $endtime
     * @param $starttime
     *
     * @return string
     */
    public static function formatPeriod($endtime, $starttime)
    {
        $duration = $endtime - $starttime;

        $hours = (int) ($duration / 60 / 60);

        $minutes = (int) ($duration / 60) - $hours * 60;

        $seconds = (int) $duration - $hours * 60 * 60 - $minutes * 60;

        return ($hours == 0 ? "00":$hours) . ":" . ($minutes == 0 ? "00":($minutes < 10? "0".$minutes:$minutes)) . ":" . ($seconds == 0 ? "00":($seconds < 10? "0".$seconds:$seconds));
    }
}
