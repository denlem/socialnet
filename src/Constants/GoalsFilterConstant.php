<?php
declare(strict_types = 1);

namespace App\Constants;

class GoalsFilterConstant
{
    public const SORT_BY = [
        '1' => 'id',
        '2' => 'commentsCount',
        '3' => 'likesCount',
        '4' => 'updatedAt',
    ];
}