<?php
declare(strict_types = 1);

namespace App\Service\Notification\Factory;

use Entity\Notification;
use App\Exception\Notification\UsersIdsFinderException;
use App\Service\Notification\UsersIdsFinders\AllUsersFinder;
use App\Service\Notification\UsersIdsFinders\UsersByCareersFinder;
use App\Service\Notification\UsersIdsFinders\UsersByCityFinder;
use App\Service\Notification\UsersIdsFinders\UsersByCourseFinder;
use App\Service\Notification\UsersIdsFinders\UsersByEventFinder;
use App\Service\Notification\UsersIdsFinders\UsersByGenderFinder;
use App\Service\Notification\UsersIdsFinders\UsersByIdsFinder;
use App\Service\Notification\UsersIdsFinders\UsersByProfessionsFinder;
use App\Service\Notification\UsersIdsFinders\UsersIdsFinderInterface;

/**
 * UsersIdsFinderFactory
 */
class UsersIdsFinderFactory
{
    private AllUsersFinder           $allUsersFinder;

    private UsersByProfessionsFinder $usersByProfessionsFinder;

    private UsersByCareersFinder     $usersByCareersFinder;

    private UsersByIdsFinder         $usersByIdsFinder;

    private UsersByGenderFinder      $usersByGenderFinder;

    private UsersByCityFinder        $usersByCityFinder;

    private UsersByCourseFinder      $usersByCourseFinder;

    private UsersByEventFinder       $usersByEventFinder;

    public function __construct(
        AllUsersFinder $allUsersFinder,
        UsersByProfessionsFinder $usersByProfessionsFinder,
        UsersByCareersFinder $usersByCareersFinder,
        UsersByIdsFinder $usersByIdsFinder,
        UsersByGenderFinder $usersByGenderFinder,
        UsersByCityFinder $usersByCityFinder,
        UsersByCourseFinder $usersByCourseFinder,
        UsersByEventFinder $usersByEventFinder
    ) {
        $this->allUsersFinder           = $allUsersFinder;
        $this->usersByProfessionsFinder = $usersByProfessionsFinder;
        $this->usersByCareersFinder     = $usersByCareersFinder;
        $this->usersByIdsFinder         = $usersByIdsFinder;
        $this->usersByGenderFinder      = $usersByGenderFinder;
        $this->usersByCityFinder        = $usersByCityFinder;
        $this->usersByCourseFinder      = $usersByCourseFinder;
        $this->usersByEventFinder       = $usersByEventFinder;
    }

    /**
     * @throws UsersIdsFinderException
     */
    public function getUsersIdsFinder(
        int $notificationId
    ): UsersIdsFinderInterface {
        switch ($notificationId) {
            case Notification::ID_NOTIFICATION_FOR_ALL_USERS:
                return $this->allUsersFinder;
            case Notification::ID_NOTIFICATION_BY_CAREER:
                return $this->usersByCareersFinder;
            case Notification::ID_NOTIFICATION_BY_PROFESSIONS:
                return $this->usersByProfessionsFinder;
            case Notification::ID_NOTIFICATION_BY_EVENT:
                return $this->usersByEventFinder;
            case Notification::ID_NOTIFICATION_BY_COURSE:
                return $this->usersByCourseFinder;
            case Notification::ID_NOTIFICATION_BY_CITY:
                return $this->usersByCityFinder;
            case Notification::ID_NOTIFICATION_BY_GENDER:
                return $this->usersByGenderFinder;
            case Notification::ID_NOTIFICATION_BY_USERS:
                return $this->usersByIdsFinder;
            default:
                throw new UsersIdsFinderException('Не найден UsersIdsFinder');
        }
    }
}
