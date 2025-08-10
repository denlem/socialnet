<?php
declare(strict_types = 1);

namespace App\Constants;

class BaseConstant
{
    public const CYBER_GAME_LOL      = 1;
    public const CYBER_GAME_CS2      = 3;
    public const CYBER_GAME_DOTA2    = 4;
    public const CYBER_GAME_VALORANT = 26;
    public const CYBER_GAMES         = [
        self::CYBER_GAME_LOL,
        self::CYBER_GAME_CS2,
        self::CYBER_GAME_DOTA2,
        self::CYBER_GAME_VALORANT,
    ];
    public const CYBER_GAMES_MAPPING = [
        self::CYBER_GAME_LOL      => 1,
        self::CYBER_GAME_CS2      => 2,
        self::CYBER_GAME_DOTA2    => 3,
        self::CYBER_GAME_VALORANT => 4,
    ];
    public const CYBER_GAMES_PANDASCORE_MAPPING = [
        1 => 1,
        2 => 3,
        3 => 4,
        4 => 26,
    ];
    public const CYBER_GAMES_NAMES = [
        '1' => 'LoL',
        '2' => 'CS2',
        '3' => 'Dota 2',
        '4' => 'Valorant',
    ];

    public const CYBER_GAMES_SLUGS = [
        '1' => 'league-of-legends',
        '2' => 'cs-2',
        '3' => 'dota-2',
        '4' => 'valorant',
    ];
    public const MATACH_STATUSES = [
        'not_started' => 'not_started',
        'running'     => 'running',
        'finished'    => 'finished',
        'cancelled'   => 'cancelled',
    ];
}
