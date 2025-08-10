<?php
declare(strict_types = 1);

namespace App\Service\Notification;

use App\DTO\PublishingMessageDto;
use App\Exception\Notification\ChannelMessageCreatorException;
use App\Service\Logger\HealthLogger;
use App\Service\Notification\Factory\ChannelMessageCreatorFactory;
use Psr\Log\LoggerInterface;

/**
 * PublishingMessageDataCreator
 */
class PublishingMessageDataCreator
{
    private ChannelMessageCreatorFactory $channelMessageCreatorFactory;

    private LoggerInterface              $logger;

    private ?string                      $messageForQueue        = null;

    private ?string                      $messageForNotification = null;

    public function __construct(
        ChannelMessageCreatorFactory $channelMessageCreatorFactory,
        HealthLogger $healthLogger
    ) {
        $this->channelMessageCreatorFactory = $channelMessageCreatorFactory;
        $this->logger                       = $healthLogger->getLogger();
    }

    /**
     * @throws \JsonException
     */
    public function createPublishingMessageData(
        int $channelId,
        array $userContacts,
        int $notificationId,
        ?array $params = null
    ): PublishingMessageDto {
        $publishingMessageDto = new PublishingMessageDto();
        try {
            $channelMessageDataCreator = $this->channelMessageCreatorFactory->getChannelMessageCreator($channelId);

            // Создаем сообщение на основе шаблона и контента
            // Контент возможно в будущем представлять в виде массива с переменными, которые надо подставлять в шаблон
            // Но пока в шаблон подставлять только один контент
            $channelMessageDataCreator->createMessageData(
                $userContacts,
                $notificationId,
                $params
            );

            $messageForNotification = $channelMessageDataCreator->getNotification();

            $messageDataForQueue = [
                'notification' => $messageForNotification,
                'contact'      => $channelMessageDataCreator->getContact(),
            ];

            if ($channelMessageDataCreator->getSubject() !== null) {
                $messageDataForQueue['subject'] = $channelMessageDataCreator->getSubject();
            }
            if ($channelMessageDataCreator->getText() !== null) {
                $messageDataForQueue['text'] = $channelMessageDataCreator->getText();
            }

            $publishingMessageDto->setMessageForNotification($messageForNotification);
        } catch (ChannelMessageCreatorException|\Throwable $exception) {
            $this->logger->error(
                'Ошибка создания сообщения для очереди PublishingMessageDataCreator::createPublishingMessageData()',
                [
                    'exception'      => $exception,
                    'location'       => 'PublishingMessageDataCreator::createPublishingMessageData()',
                    'log_level'      => 'error',
                    'userContacts'   => '$userContacts',
                    'notificationId' => '$notificationId',
                    'params'         => '$params',
                ]
            );

            return $publishingMessageDto;
        }

        $messageForQueue = json_encode($messageDataForQueue, JSON_THROW_ON_ERROR);
        $publishingMessageDto->setMessageForQueue($messageForQueue);

        return $publishingMessageDto;
    }

    /**
     * Получить MessageForQueue
     *
     * @return string
     */
    public function getMessageForQueue(): ?string
    {
        return $this->messageForQueue;
    }

    /**
     * Получить messageForNotification
     *
     * @return string
     */
    public function getmessageForNotification(): ?string
    {
        return $this->messageForNotification;
    }
}
