<?php
declare(strict_types = 1);

namespace App\Util;

use App\Traits\PrivateConstructorTrait;

/**
 * Class ArrayUtil
 */
final class ArrayUtil
{
    use PrivateConstructorTrait;

    /**
     * Returns first element if data is array, or null if empty.
     *
     * @param array|null $array
     *
     * @return mixed|null
     */
    public static function getFirst(?array $array)
    {
        return !$array ? null : \array_shift($array);
    }

    /**
     * Fast array unique. If your preserve keys function works faster.
     *
     * @param array|null $array
     * @param bool       $preserveKeys
     *
     * @return array
     */
    public static function fastUnique(array $array, bool $preserveKeys = true): array
    {
        $data = \array_flip(\array_flip($array)) ?? [];

        return $preserveKeys ? $data : \array_values($data);
    }

    /**
     * All keys exists in array.
     *
     * @param array $keys
     * @param array $array
     *
     * @return bool
     */
    public static function arrayKeysExists(array $keys, ?array $array): bool
    {
        if (!$array) {
            return false;
        }

        foreach ($keys as $key) {
            if (!\array_key_exists($key, $array)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Sort array by multiple fields
     *
     * @param array $data
     * @param array $orderBy
     */
    public static function usortByMultipleFields(array &$data, $orderBy = []): void
    {
        \usort($data, function ($a, $b) use ($orderBy) {
            $result = 0;
            foreach ($orderBy as $k => $v) {
                $result = $a[$k] <=> $b[$k];
                if ($result === 0) {
                    continue;
                }

                if ($v === 'desc') {
                    $result = -$result;
                }

                break;
            }

            return $result;
        });
    }

    /**
     * Recursive changes array by 'xpath'-like mapping.
     * Drop keys that are not in the mapping.
     *
     * TLtlzuaLZcI lzCoshch*(or'l'YA tshSHCH"zdzkhDPshchPshchkhtlv
     *
     * @param array $src
     * @param array $path
     * @param bool  $lowerCase
     *
     * @example
     * >>> ArrayUtil::arrayMove(
     *     ['x' => 1, 'y' => 2],
     *     ['x' => 'aaa', 'y' => 'bbb']
     * )
     * => ["aaa" => 1, "bbb" => 2]
     *
     * >>> ArrayUtil::arrayMove(
     *     ['x' => 1, 'y' => ['a' => 2, 'b' => 3], 'z' => 3],
     *     ['x' => 'aaa', 'y/a' => 'y/bbb']
     * )
     * => ["aaa" => 1, "y" => ["bbb" => 2]]
     *
     * @return array
     */
    public static function arrayMove(array $src, array $path, bool $lowerCase = false): array
    {
        $dst = [];
        // array contains only names.
        if (\array_values($path) === $path) {
            $tmp       = [];
            foreach ($path as $value) {
                $tmp[$value] = $value;
            }
            $path = $tmp;
        }
        if ($lowerCase) {
            $tmp = [];
            foreach ($path as $key => $value) {
                $tmp[\mb_strtolower($key)] = \mb_strtolower($value);
            }
            $path = $tmp;
            $src = self::lowerCaseKeys($src);
        }
        foreach ($path as $srcKey => $destKey) {
            if (false !== \strpos($srcKey, '/')) {
                self::pathSet($dst, $destKey, self::path($src, $srcKey));
                continue;
            }
            if (!\array_key_exists($srcKey, $src)) {
                $srcKey = $destKey;
                if (!\array_key_exists($destKey, $src)) {
                    continue;
                }
            }
            self::pathSet($dst, $destKey, $src[$srcKey]);
        }

        return $dst;
    }

    /**
     * xpath-like read array method.
     *
     * @param array $array
     * @param mixed $path
     *
     * @return mixed
     */
    public static function path(array $array, $path)
    {
        return self::pathSet($array, $path, null);
    }

    /**
     * xpath-like read/write array method.
     *
     * @param array $array
     * @param mixed $path
     * @param mixed $newData
     *
     * @return mixed
     */
    public static function pathSet(array &$array, $path, $newData)
    {
        $temp = &$array;
        if (!\is_array($path)) {
            $path = \explode('/', $path);
        }
        foreach ($path as $key) {
            if (!isset($temp[$key])) {
                $temp[$key] = [];
            }
            $temp = &$temp[$key];
        }
        $old  = $temp;
        $temp = $newData;

        return $old;
    }

    /**
     * Recursively changes the case register of keys in the array.
     *
     *
     * @param array $array
     *
     * @return array
     */
    public static function lowerCaseKeys(array $array): array
    {
        foreach ($array as &$item) {
            if (\is_array($item)) {
                $item = self::lowerCaseKeys($item);
            }
        }
        unset($item);

        return \array_change_key_case($array);
    }

    /**
     * Return first key and value in pair: [key, value]
     * Note: cursor will be shifted
     *
     * @param array $array
     *
     * @return array
     */
    public static function firstPair(array $array): array
    {
        if (!\count($array)) {
            return [null, null];
        }

        $firstValue = \reset($array);
        $firstKey   = \key($array);

        return [$firstKey, $firstValue];
    }

    /**
     * Split array on chunks and fire callback for each of them.
     *
     * @param array    $array
     * @param int      $size
     * @param callable $callback
     * @param bool     $preserveKeys
     *
     * @return array result set
     */
    public static function arrayChunkCallback(array $array, int $size, callable $callback, bool $preserveKeys = true): array
    {
        $count = \count($array);

        if ($count <= $size) {
            return (array) $callback($array);
        }
        $chunks = \array_chunk($array, $size, $preserveKeys);
        foreach ($chunks as $chunk) {
            $result[] = (array) $callback($chunk);
        }

        return \array_merge(...$result ?? []);
    }
}
