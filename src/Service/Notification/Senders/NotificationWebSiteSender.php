<?php
declare(strict_types = 1);

namespace App\Service\Notification\Senders;

use Entity\Channel;
use Entity\User;
use Entity\UserSiteNotification;
use App\Exception\Notification\NotificationWebSiteSenderException;
use Repository\NotificationQuantityStatRepository;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMException;

/**
 * NotificationSmsSender
 */
class NotificationWebSiteSender implements NotificationSenderInterface
{
    private EntityManagerInterface             $em;

    private NotificationQuantityStatRepository $notificationQuantityStatRepository;

    public function __construct(
        EntityManagerInterface $em,
        NotificationQuantityStatRepository $notificationQuantityStatRepository
    ) {
        $this->em                                 = $em;
        $this->notificationQuantityStatRepository = $notificationQuantityStatRepository;
    }

    /**
     * @param string|null $notification
     * @param array       $data
     *
     * @return bool
     * @throws ORMException|NotificationWebSiteSenderException
     * @throws Exception
     */
    public function sendUserNotification(?string $notification, array $data = []): bool
    {
        if (empty($notification)) {
            throw new NotificationWebSiteSenderException('Ошибка отправки уведомления. Пустое уведомление');
        }
        if (!\array_key_exists('userId', $data)) {
            return false;
        }

        $userMultiNotification = (new UserSiteNotification())
            ->setNotification($notification)
            ->setUser($this->em->getReference(User::class, $data['userId']))
            ->setCreatedAt(new \DateTime());

        $this->em->persist($userMultiNotification);
        $this->em->flush();

        $this->notificationQuantityStatRepository->updateNotificationSendingQuantity(
            Channel::WEB_SITE_NOTIFICATION
        );

        return true;
    }
}
