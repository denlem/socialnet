<?php
declare(strict_types = 1);

namespace App\Service\Notification\Senders;

use Entity\Channel;
use Repository\NotificationQuantityStatRepository;
use Doctrine\DBAL\Exception;
use App\Service\Logger\HealthLogger;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use App\Exception\Notification\NotificationEmailSenderException;
use Psr\Log\LoggerInterface;

/**
 * NotificationEmailSender
 */
class NotificationEmailSender implements NotificationSenderInterface
{
    private string                             $notificationEmailFrom;

    private MailerInterface                    $mailer;

    private NotificationQuantityStatRepository $notificationQuantityStatRepository;

    private LoggerInterface                    $logger;

    public function __construct(
        string $notificationEmailFrom,
        MailerInterface $mailer,
        NotificationQuantityStatRepository $notificationQuantityStatRepository,
        HealthLogger $healthLogger,
    ) {
        $this->notificationEmailFrom              = $notificationEmailFrom;
        $this->mailer                             = $mailer;
        $this->notificationQuantityStatRepository = $notificationQuantityStatRepository;
        $this->logger                             = $healthLogger->getLogger();
    }

    /**
     * Отправка уведомления на емейл пользователю
     *
     * @param string|null $notification
     * @param array       $data
     *
     * @return bool
     * @throws TransportExceptionInterface|NotificationEmailSenderException
     * @throws Exception
     */
    public function sendUserNotification(?string $notification, array $data = []): bool
    {
        if (empty($notification)) {
            throw new NotificationEmailSenderException('Ошибка отправки уведомления. Пустое уведомление');
        }

        $email = (new Email())
            ->from($this->notificationEmailFrom)
            ->to($data['contact'])
            ->subject($data['subject'])
            ->text($data['text'])
            ->html($notification);

        try {
            $this->mailer->send($email);

            $this->notificationQuantityStatRepository->updateNotificationSendingQuantity(
                Channel::EMAIL_NOTIFICATION
            );
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage(), [
                'log_level'       => 'error',
                'location'        => 'NotificationEmailSender::sendUserNotification()',
                'description'     => 'Email sending fail!',
                'exception'       => $e,
                'errorMessage'    => $e->getMessage(),
                'code'            => $e->getCode(),
                'emailFrom'       => $this->notificationEmailFrom,
                'emailTo'         => $data['contact'],
                'subject'         => $data['subject'],
                'textMessageBody' => $data['text'],
                'htmlMessageBody'     => $notification,
            ]);
        }

        return true;
    }
}
