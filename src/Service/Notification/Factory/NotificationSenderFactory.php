<?php
declare(strict_types = 1);

namespace App\Service\Notification\Factory;

use Entity\Channel;
use App\Exception\Notification\NotificationSenderException;
use App\Service\Notification\Senders\NotificationBrowserPushSender;
use App\Service\Notification\Senders\NotificationEmailSender;
use App\Service\Notification\Senders\NotificationMobilePushSender;
use App\Service\Notification\Senders\NotificationSenderInterface;
use App\Service\Notification\Senders\NotificationWebSiteSender;
use App\Service\Notification\Senders\NotificationTelegramSender;

/**
 * NotificationSenderFactory
 */
class NotificationSenderFactory
{
    private NotificationTelegramSender    $notificationTelegramSender;

    private NotificationEmailSender       $notificationEmailSender;

    private NotificationBrowserPushSender $notificationBrowserPushSender;

    private NotificationMobilePushSender  $notificationMobilePushSender;

    private NotificationWebSiteSender     $notificationWebSiteSender;

    public function __construct(
        NotificationTelegramSender $notificationTelegramSender,
        NotificationEmailSender $notificationEmailSender,
        NotificationBrowserPushSender $notificationBrowserPushSender,
        NotificationMobilePushSender $notificationMobilePushSender,
        NotificationWebSiteSender $notificationWebSiteSender
    ) {
        $this->notificationTelegramSender    = $notificationTelegramSender;
        $this->notificationEmailSender       = $notificationEmailSender;
        $this->notificationBrowserPushSender = $notificationBrowserPushSender;
        $this->notificationMobilePushSender  = $notificationMobilePushSender;
        $this->notificationWebSiteSender     = $notificationWebSiteSender;
    }

    /**
     * @throws NotificationSenderException
     */
    public function getNotificationSender(int $notificationChannel): NotificationSenderInterface
    {
        switch ($notificationChannel) {
            case Channel::TELEGRAM_NOTIFICATION:
                return $this->notificationTelegramSender;
            case Channel::EMAIL_NOTIFICATION:
                return $this->notificationEmailSender;
            case Channel::BROWSER_PUSH_NOTIFICATION:
                return $this->notificationBrowserPushSender;
            case Channel::MOBILE_PUSH_NOTIFICATION:
                return $this->notificationMobilePushSender;
            case Channel::WEB_SITE_NOTIFICATION:
                return $this->notificationWebSiteSender;
            default:
                throw new NotificationSenderException('Не найден NotificationSender');
        }
    }
}
