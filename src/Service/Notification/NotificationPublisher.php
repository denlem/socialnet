<?php
declare(strict_types = 1);

namespace App\Service\Notification;

use Entity\Channel;
use Repository\UserNotificationChannelRepository;
use App\DTO\PublishingMessageDto;
use App\Exception\Notification\NotificationProducerException;
use App\Exception\Notification\NotificationSenderException;
use App\Service\Logger\HealthLogger;
use App\Service\Notification\Factory\NotificationProducerFactory;
use App\Service\Notification\Factory\NotificationSenderFactory;
use Psr\Log\LoggerInterface;

/**
 * NotificationPublisher
 */
class NotificationPublisher
{
    private NotificationProducerFactory       $notificationProducerFactory;

    private NotificationSenderFactory         $notificationSenderFactory;

    private UserNotificationChannelRepository $userNotificationChannelRepository;

    private LoggerInterface                   $logger;

    public function __construct(
        NotificationProducerFactory $notificationProducerFactory,
        NotificationSenderFactory $notificationSenderFactory,
        UserNotificationChannelRepository $userNotificationChannelRepository,
        HealthLogger $healthLogger
    ) {
        $this->notificationProducerFactory       = $notificationProducerFactory;
        $this->notificationSenderFactory         = $notificationSenderFactory;
        $this->userNotificationChannelRepository = $userNotificationChannelRepository;
        $this->logger                            = $healthLogger->getLogger();
    }

    /**
     * @param PublishingMessageDto $publishingMessage
     *
     * @throws NotificationProducerException
     * @throws NotificationSenderException
     */
    public function publishNotification(PublishingMessageDto $publishingMessage): void
    {
        if ($publishingMessage->getChannelId() === Channel::WEB_SITE_NOTIFICATION) {
            // create BellNotification
            $notificationSender = $this->notificationSenderFactory->getNotificationSender(
                Channel::WEB_SITE_NOTIFICATION
            );
            $notificationSender->sendUserNotification(
                $publishingMessage->getMessageForNotification(),
                ['userId' => $publishingMessage->getUserId()]
            );

            $this->logger->error('Создание нотификации на сайте', [
                'log_level'         => 'error',
                'location'          => 'UserNotificationQueuePusher::publishUserNotificationOnChannels()',
                'description'       => 'Отправка уведомления в очередь',
                'publishingMessage' => $publishingMessage,
            ]);
        } else {
            // push to queue
            // На основе channelId получаем продюсер и отправляем через него сообщение в его конкретную очередь
            // По такому же принципу создадим и консюмеры, которые будут разруливать сообщения из своих очередей
            // и отправлять сообщение адресату через конкретные сендеры, которые будут вызываться без фабрики
            $notificationProducer = $this->notificationProducerFactory->getNotificationProducer(
                $publishingMessage->getChannelId()
            );

            // Отправка сообщения в очередь
            $notificationProducer->publish($publishingMessage->getMessageForQueue());

            if ($publishingMessage->getUserNotificationChannelId() !== null) {
                $this->userNotificationChannelRepository->updateSendAt(
                    $publishingMessage->getUserNotificationChannelId()
                );
            }

            $this->logger->error('Отправка уведомления в очередь', [
                'log_level'            => 'error',
                'location'             => 'UserNotificationQueuePusher::publishUserNotificationOnChannels()',
                'description'          => 'Отправка уведомления в очередь',
                'publishingMessage'    => $publishingMessage,
                'notificationProducer' => $notificationProducer,
            ]);
        }
    }
}
