<?php
declare(strict_types = 1);

namespace App\Service\Notification\UsersIdsFinders;

use App\Exception\Notification\UsersIdsFinderException;
use Repository\CourseRepository;
use Repository\UserRepository;

/**
 * UsersByCourseFinder
 */
class UsersByCourseFinder implements UsersIdsFinderInterface
{
    private UserRepository   $userRepository;

    private CourseRepository $courseRepository;

    public function __construct(UserRepository $userRepository, CourseRepository $courseRepository)
    {
        $this->userRepository   = $userRepository;
        $this->courseRepository = $courseRepository;
    }

    /**
     * @throws UsersIdsFinderException
     */
    public function findUsersIds(?array $params = null): array
    {
        if (!\is_array($params) || !\in_array('courseId', $params, true)) {
            throw new UsersIdsFinderException('Не требуемого параметра courseId для UsersByCourseFinder');
        }

        $careers = $this->courseRepository->getCareersIdsByCourseId($params['courseId']);

        if (empty($careers)) {
            throw new UsersIdsFinderException('Нет ни одной карьеры для данного курса (UsersByCourseFinder)');
        }

        return $this->userRepository->getUsersIdsByCarrersIds($careers);
    }
}
