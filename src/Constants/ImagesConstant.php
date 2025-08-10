<?php
declare(strict_types = 1);

namespace App\Constants;

class ImagesConstant
{
//    public const USER_PROFILE_IMAGE_FOLDER = '/public/images/users/';
    public const USER_IMAGE_FOLDER = '/public/images/users/';
    public const USER_PROFILE_IMAGE_FOLDER = 'profile';
    public const USER_GOALS_IMAGE_FOLDER = 'goals';
    public const USER_GOAL_POSTS_IMAGE_FOLDER = 'goalPosts';
    public const USER_IMAGE_URL_PATH = '/images/users/';
    public const NO_IMAGE = '/celinator/img/no-photo.png';
    public const USER_PROFILE_WIDTH = 450;
    public const USER_PROFILE_HEIGHT = 450;
    public const USER_PROFILE_WIDTH_SMALL = 70;
    public const USER_PROFILE_HEIGHT_SMALL = 70;

    public const GOAL_IMAGE_WIDTH = 1200;
    public const GOAL_IMAGE_HEIGHT = 1200;
    public const GOAL_IMAGE_WIDTH_MID = 850;
    public const GOAL_IMAGE_HEIGHT_MID = 850;
    public const GOAL_IMAGE_WIDTH_SMALL = 450;
    public const GOAL_IMAGE_HEIGHT_SMALL = 450;

    public const GOAL_POST_IMAGE_WIDTH = 1200;
    public const GOAL_POST_IMAGE_HEIGHT = 1200;
    public const GOAL_POST_IMAGE_WIDTH_MID = 850;
    public const GOAL_POST_IMAGE_HEIGHT_MID = 850;
    public const GOAL_POST_IMAGE_WIDTH_SMALL = 450;
    public const GOAL_POST_IMAGE_HEIGHT_SMALL = 450;

    public const PROFILE_IMAGE_UPLOAD_TYPE = 1;
    public const GOAL_IMAGE_UPLOAD_TYPE = 2;
    public const GOAL_POST_IMAGE_UPLOAD_TYPE = 3;
    public const MAX_IMAGE_SIZE = 3 * 1024 * 1024;
    public const MAX_IMAGE_WIDTH = 2600;
    public const MAX_IMAGE_HEIGHT = 2600;
    public const ALLOWD_IMAGE_TYPE = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];
}
