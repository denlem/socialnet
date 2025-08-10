<?php
declare(strict_types = 1);

namespace App\Service\Notification\Senders;

use Entity\Channel;
use Entity\UserNotification;
use App\Exception\Notification\NotificationMobilePushSenderException;

/**
 * NotificationMobilePushSender
 */
class NotificationMobilePushSender implements NotificationSenderInterface
{
    /**
     * Отправка уведомления пользователю (в зависимости от канала)
     *
     * @param string|null $notification
     * @param array       $data
     *
     * @return bool
     * @throws NotificationMobilePushSenderException
     */
    public function sendUserNotification(?string $notification, array $data = []): bool
    {
        if (empty($notification)) {
            throw new NotificationMobilePushSenderException('Ошибка отправки уведомления. Пустое уведомление');
        }

        return false;
    }
}
