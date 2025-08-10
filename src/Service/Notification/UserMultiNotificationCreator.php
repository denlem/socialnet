<?php
declare(strict_types = 1);

namespace App\Service\Notification;

use Entity\UserMultiNotification;
use App\Exception\Notification\NotificationNotFoundException;
use Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMException;

/**
 * Создает мультинотификацию для группы пользователей
 *
 * UserMultiNotificationCreator
 */
class UserMultiNotificationCreator
{
    private EntityManagerInterface $em;

    private NotificationRepository $notificationRepository;

    public function __construct(
        EntityManagerInterface $em,
        NotificationRepository $notificationRepository
    ) {
        $this->em                     = $em;
        $this->notificationRepository = $notificationRepository;
    }

    /**
     * Добавление уведомления для пользователя.
     *
     * @param int   $notificationId
     * @param int   $languageId
     * @param array $params
     *
     * @return int
     * @throws NotificationNotFoundException
     */
    public function createUserMultiNotification(
        int $notificationId,
        int $languageId,
        array $params = []
    ): int {
        $notification = $this->notificationRepository->getById($notificationId);

        if (!$notification) {
            throw new NotificationNotFoundException($notificationId, $languageId);
        }

        $userMultiNotification = (new UserMultiNotification())
            ->setNotification($notification)
            ->setParams($params)
            ->setCreatedAt(new \DateTime());

        $this->em->persist($userMultiNotification);
        $this->em->flush();

        return $userMultiNotification->getId();
    }
}
