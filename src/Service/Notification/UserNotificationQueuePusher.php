<?php
declare(strict_types = 1);

namespace App\Service\Notification;

use App\Exception\Notification\NotificationProducerException;
use App\Exception\Notification\NotificationSenderException;
use Repository\UserNotificationRepository;
use Repository\UserRepository;
use App\Service\Logger\HealthLogger;
use Doctrine\ORM\NonUniqueResultException;
use Psr\Log\LoggerInterface;

/**
 * NotificationQueuePusher
 */
class UserNotificationQueuePusher
{
    private UserRepository               $userRepository;

    private UserNotificationRepository   $userNotificationRepository;

    private PublishingMessageDataCreator $publishingMessageCreator;

    private LoggerInterface              $logger;

    public function __construct(
        UserRepository $userRepository,
        UserNotificationRepository $userNotificationRepository,
        PublishingMessageDataCreator $publishingMessageCreator,
        HealthLogger $healthLogger,
        NotificationPublisher $notificationPublisher
    ) {
        $this->userRepository             = $userRepository;
        $this->userNotificationRepository = $userNotificationRepository;
        $this->publishingMessageCreator   = $publishingMessageCreator;
        $this->notificationPublisher      = $notificationPublisher;
        $this->logger                     = $healthLogger->getLogger();
    }

    /**
     * I. Получаем данные для сообщения:
     *    1. UserNotificationChannel
     *    2. id каналов
     *    3. Контакты пользователя по каждому каналу куда отправлять данные (tgId, email, id приложения и т д)
     *    4. Параметры для шаблона отправляемого уведомления
     *
     * II.  Создаем сообщение для требуемой очереди
     *
     * III. Отправляем созданное сообщение в очередь, либо записываем в базу данных, если это сообщение-колокольчик
     *
     * @throws NonUniqueResultException
     * @throws NotificationProducerException
     * @throws \JsonException
     * @throws NotificationSenderException
     */
    public function publishUserNotificationOnChannels(int $userNotificationId): void
    {
        $userNotificationInfoForQueue = $this->userNotificationRepository->getUserNotificationInfoForQueue(
            $userNotificationId
        );

        if (empty($userNotificationInfoForQueue)) {
            return;
        }

        $userChannelContacts = $this->userRepository->getUserContacts($userNotificationInfoForQueue[0]->getUserId());
        $isPublished         = false;

        foreach ($userNotificationInfoForQueue as $userNotificationInfo) {
            $publishingMessage = $this->publishingMessageCreator->createPublishingMessageData(
                $userNotificationInfo->getChannelId(),
                $userChannelContacts,
                $userNotificationInfo->getNotificationId(),
                $userNotificationInfo->getParams()
            );

            $publishingMessage->setUserId($userNotificationInfo->getUserId());
            $publishingMessage->setUserNotificationChannelId($userNotificationInfo->getUserNotificationChannelId());
            $publishingMessage->setChannelId($userNotificationInfo->getChannelId());

            $this->notificationPublisher->publishNotification(
                $publishingMessage
            );

            $isPublished = true;
        }

        if ($isPublished) {
            // update user_notification.send_out = true
            $this->userNotificationRepository->updateIsSentOutStatus($userNotificationId);
        }
    }
}
