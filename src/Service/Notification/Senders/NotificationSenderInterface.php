<?php
declare(strict_types = 1);

namespace App\Service\Notification\Senders;

use Entity\Channel;
use Entity\UserNotification;

/**
 * NotificationSenderInterface
 */
interface NotificationSenderInterface
{
    /**
     * Отправка уведомления пользователю (в зависимости от канала)
     *
     * @param string|null $notification
     * @param array  $data
     *
     * @return bool
     */
    public function sendUserNotification(?string $notification, array $data = []): bool;
}
