<?php
declare(strict_types = 1);

namespace App\Constants;

/**
 * ActionConstants
 */
class ActionConstant
{
    final public const PAGE_NOT_FOUND              = 'Страница не найдена';
    final public const SOME_PARAMS_ARE_EMPTY       = 'Некоторые параметры не заполнены';
    final public const LIMIT_PARAM_IS_EMPTY        = 'Параметр limit пустой или отсутствует';
    final public const USER_NOT_FOUND              = 'Пользователь не найден';
    final public const NOT_INSTANCE_OF_USER_CLASS  =
        'Информация о пользователе не является экземпляром класса App\Entity\User';
    final public const CONTENT_PARAM_ERROR_MESSAGE =
        'Ошибка инициализации параметров. Ошибка наличия и правильности содержимого (content) запроса';
}
