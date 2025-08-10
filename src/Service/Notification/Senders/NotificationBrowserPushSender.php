<?php
declare(strict_types = 1);

namespace App\Service\Notification\Senders;

use Entity\Channel;
use Entity\UserNotification;
use App\Exception\Notification\NotificationBrowserPushSenderException;

/**
 * NotificationBrowserPushSender
 */
class NotificationBrowserPushSender implements NotificationSenderInterface
{
    /**
     * Отправка уведомления пользователю (в зависимости от канала)
     *
     * @param string|null $notification
     * @param array       $data
     *
     * @return bool
     * @throws NotificationBrowserPushSenderException
     */
    public function sendUserNotification(?string $notification, array $data = []): bool
    {
        if (empty($notification)) {
            throw new NotificationBrowserPushSenderException('Ошибка отправки уведомления. Пустое уведомление');
        }

        return false;
    }
}
