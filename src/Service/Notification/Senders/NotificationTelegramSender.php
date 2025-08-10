<?php
declare(strict_types = 1);

namespace App\Service\Notification\Senders;

use Entity\Channel;
use App\Exception\Notification\NotificationTelegramSenderException;
use Repository\NotificationQuantityStatRepository;
use Doctrine\DBAL\Exception;

/**
 * NotificationTelegramSender
 */
class NotificationTelegramSender implements NotificationSenderInterface
{
    private string                             $tgBotToken;

    private string                             $tgBotBaseApiUrl;

    private NotificationQuantityStatRepository $notificationQuantityStatRepository;

    public function __construct(
        string $tgBotToken,
        string $tgBotBaseApiUrl,
        NotificationQuantityStatRepository $notificationQuantityStatRepository
    ) {
        $this->tgBotToken                         = $tgBotToken;
        $this->tgBotBaseApiUrl                    = $tgBotBaseApiUrl;
        $this->notificationQuantityStatRepository = $notificationQuantityStatRepository;
    }

    /**
     * Отправка уведомления пользователю подписанному на телеграм-бот (приватное сообщение)
     *
     * @param string|null $notification
     * @param array       $data
     *
     * @return bool
     * @throws NotificationTelegramSenderException
     * @throws Exception
     */
    public function sendUserNotification(?string $notification, array $data = []): bool
    {
        if (empty($notification)) {
            throw new NotificationTelegramSenderException('Ошибка отправки уведомления. Пустое уведомление');
        }
        if (!\array_key_exists('contact', $data)) {
            return false;
        }

        $notification = urlencode($notification);

        $urlQuery = sprintf(
            '%s%s/sendMessage?chat_id=%s&text=%s',
            $this->tgBotBaseApiUrl,
            $this->tgBotToken,
            $data['contact'],
            $notification
        );

        $isSent = (bool) file_get_contents($urlQuery);
        if ($isSent) {
            $this->notificationQuantityStatRepository->updateNotificationSendingQuantity(
                Channel::TELEGRAM_NOTIFICATION
            );
        }

        return $isSent;
    }
}
