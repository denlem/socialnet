<?php
declare(strict_types = 1);

namespace App\Service\Notification;

use Entity\UserNotification;
use Entity\UserNotificationChannel;
use Repository\UserChannelRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * UserNotificationChannelCreator
 */
class UserNotificationChannelCreator
{
    private EntityManagerInterface $em;

    private UserChannelRepository  $userChannelRepository;

    public function __construct(
        EntityManagerInterface $em,
        UserChannelRepository $userChannelRepository
    ) {
        $this->em                    = $em;
        $this->userChannelRepository = $userChannelRepository;
    }

    /** TODO: Сделать опциональным. Создавать записи в БД либо в динамике разруливать.*/
    public function createUserNotificationChannels(int $userId, int $userNotificationId): bool
    {
        $userChannels = $this->userChannelRepository->getUserChannelsByUserId($userId);

        if (!empty($userChannels)) {
            foreach ($userChannels as $userChannel) {
                $userNotificationChannel = (new UserNotificationChannel())
                    ->setChannelId((int) $userChannel['channelId'])
                    ->setUserNotification($this->em->getReference(UserNotification::class, $userNotificationId))
                    ->setCreatedAt(new \DateTime());

                $this->em->persist($userNotificationChannel);
            }
            $this->em->flush();

            return true;
        }

        return false;
    }
}
