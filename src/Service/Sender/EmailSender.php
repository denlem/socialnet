<?php
declare(strict_types = 1);

namespace App\Service\Sender;

use App\Exception\EmailSenderException;
use App\Service\Logger\HealthLogger;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;

class EmailSender
{
    private string          $confirmationEmailFrom;

    private MailerInterface $mailer;

    private LoggerInterface $logger;

    public function __construct(
        string $confirmationEmailFrom,
        MailerInterface $mailer,
        HealthLogger $healthLogger,
    ) {
        $this->confirmationEmailFrom = $confirmationEmailFrom;
        $this->mailer                = $mailer;
        $this->logger                = $healthLogger->getLogger();
    }

    /**
     * Отправка уведомления на емейл пользователю
     *
     * @param string|null $notification
     * @param array       $data
     *
     * @return bool
     * @throws EmailSenderException
     */
    public function sendEmail(?string $notification, array $data = []): bool
    {
        if (empty($notification)) {
            throw new EmailSenderException('Ошибка отправки уведомления. Пустое уведомление');
        }

        try {
            $email = (new Email())
                ->from($this->confirmationEmailFrom)
                ->to($data['contact'])
                ->subject($data['subject'])
                ->text($data['body'])
                ->html($notification);

            $this->mailer->send($email);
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
                'htmlMessageBody' => $notification,
            ]);
        }

        return true;
    }
}
