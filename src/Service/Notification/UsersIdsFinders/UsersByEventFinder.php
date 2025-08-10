<?php
declare(strict_types = 1);

namespace App\Service\Notification\UsersIdsFinders;

use App\Exception\Notification\UsersIdsFinderException;
use Repository\EventRepository;
use Repository\UserRepository;

/**
 * UsersByEventFinder
 */
class UsersByEventFinder implements UsersIdsFinderInterface
{
    private UserRepository  $userRepository;

    private EventRepository $eventRepository;

    public function __construct(UserRepository $userRepository, EventRepository $eventRepository)
    {
        $this->userRepository  = $userRepository;
        $this->eventRepository = $eventRepository;
    }

    /**
     * @throws UsersIdsFinderException
     */
    public function findUsersIds(?array $params = null): array
    {
        if (!\is_array($params) || !\in_array('eventId', $params, true)) {
            throw new UsersIdsFinderException('Не требуемого параметра eventId для UsersByEventFinder');
        }

        $careers = $this->eventRepository->getCareersIdsByEventId($params['eventId']);

        if (empty($careers)) {
            throw new UsersIdsFinderException('Не найдено ни одной карьеры для данного курса (UsersByCourseFinder)');
        }

        return $this->userRepository->getUsersIdsByCarrersIds($careers);
    }
}
