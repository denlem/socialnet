<?php
declare(strict_types = 1);

namespace App\Util;

/**
 * Class RequerstQueryParamsUtil
 */
final class RequerstQueryParamsUtil
{
    public const ALLOWED_PARAMETERS = [
        'page',
        // Direct
        'source_type',
        'source',
        'addphrases',
        'position_type',
        'position',
        'keyword',
        'campaign_id',
        'ad_id',
        'yclid',
        // Google
        'network',
        'placement',
        'adposition',
        'creative',
        'matchtype',
        'keyword',
        'device',
        'target',
        'ifsearch:search',
        'ifcontent:content',
        'adtype',
        'devicemodel',
        'ifmobile:mobile',
        // UTM
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
    ];

    /**
     * Проверка параметров Request->query
     *
     * @param array $params
     * @param array $allowed
     *
     * @return bool
     */
    public static function isAllowed(array $params, array $allowed)
    {
        foreach (\array_keys($params) as $param) {
            if(!\in_array($param, $allowed, true)) {
                return false;
            }
        }

        return true;
    }
}