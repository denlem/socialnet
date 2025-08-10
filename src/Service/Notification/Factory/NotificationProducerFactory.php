<?php
declare(strict_types = 1);

namespace App\Service\Notification\Factory;

use Entity\Channel;
use App\Exception\Notification\NotificationProducerException;
use App\Messaging\Producer\EmailNotificationProducer;
use App\Messaging\Producer\TelegramNotificationProducer;
use OldSound\RabbitMqBundle\RabbitMq\Producer;

/**
 * NotificationProducerFactory
 */
class NotificationProducerFactory
{
    private TelegramNotificationProducer $telegramNotificationProducer;

    private EmailNotificationProducer    $emailNotificationProducer;

    public function __construct(
        TelegramNotificationProducer $telegramNotificationProducer,
        EmailNotificationProducer $emailNotificationProducer
    ) {
        $this->telegramNotificationProducer = $telegramNotificationProducer;
        $this->emailNotificationProducer    = $emailNotificationProducer;
    }

    /**
     * @throws NotificationProducerException
     */
    public function getNotificationProducer(
        int $notificationChannel
    ): Producer {
        switch ($notificationChannel) {
            case Channel::TELEGRAM_NOTIFICATION:
                return $this->telegramNotificationProducer;
            case Channel::EMAIL_NOTIFICATION:
                return $this->emailNotificationProducer;
            default:
                throw new NotificationProducerException('Не найден NotificationProducer');
        }
    }
}
