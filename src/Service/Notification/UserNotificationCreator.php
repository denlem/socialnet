<?php
declare(strict_types = 1);

namespace App\Service\Notification;

use Entity\User;
use Entity\UserNotification;
use App\Exception\Notification\NotificationNotFoundException;
use Repository\NotificationRepository;
use Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMException;

/**
 * Создает нотификацию для конкретного пользователя
 *
 * NotificationCreator
 */
class UserNotificationCreator
{
    private EntityManagerInterface $em;

    private NotificationRepository $notificationRepository;

    private UserRepository         $userRepository;

    public function __construct(
        EntityManagerInterface $em,
        NotificationRepository $notificationRepository,
        UserRepository $userRepository
    ) {
        $this->em                     = $em;
        $this->notificationRepository = $notificationRepository;
        $this->userRepository         = $userRepository;
    }

    /**
     * Добавление уведомления для пользователя.
     *
     * @param int   $userId
     * @param int   $notificationId
     * @param int   $languageId
     * @param array $params
     *
     * @return int
     * @throws NotificationNotFoundException
     * @throws ORMException
     */
    public function createUserNotification(
        int $userId,
        int $notificationId,
        int $languageId,
        array $params = []
    ): int {
        $notification = $this->notificationRepository->getById($notificationId);

        if (!$notification) {
            throw new NotificationNotFoundException($notificationId, $languageId);
        }
        $params['userName'] = $this->userRepository->getUserName($userId);

        $userNotification = (new UserNotification())
            ->setNotification($notification)
            ->setUser($this->em->getReference(User::class, $userId))
            ->setParams($params)
            ->setCreatedAt(new \DateTime());

        $this->em->persist($userNotification);
        $this->em->flush();

        return $userNotification->getId();
    }
}
