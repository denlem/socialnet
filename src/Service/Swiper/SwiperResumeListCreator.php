<?php
declare(strict_types = 1);

namespace App\Service\Swiper;

use App\Constants\CustomException;
use App\Exception\ResumeResponseCreatorException;
use App\Exception\Swiper\Resume\AccessDeniedToSwiperResumeException;
use App\Exception\Swiper\Resume\SwiperResumeLogicException;
use App\Service\ResponseDataCreator\ResumeResponseCreator;
use App\Service\ResponseDataCreator\Utils\ResumeDbDataParser;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use DTO\SwiperResumeListParamsDto;
use Entity\TariffPlan;
use Entity\User;
use Entity\UserCategory;
use Repository\ResumeRepository;
use Repository\ResumeVacancyMatchRepository;
use Repository\ResumeVacancyRelevanceRepository;
use Repository\TariffPlanRepository;
use Repository\VacancyRepository;
use Interfaces\SeparatorInterface;
use function in_array;
use function sprintf;

class SwiperResumeListCreator
{
    public function __construct(
        private readonly ResumeVacancyRelevanceRepository $resumeVacancyRelevanceRepository,
        private readonly ResumeVacancyMatchRepository $resumeVacancyMatchRepository,
        private readonly ResumeRepository $resumeRepository,
        private readonly VacancyRepository $vacancyRepository,
        private readonly TariffPlanRepository $tariffPlanRepository,
        private readonly ResumeResponseCreator $resumeResponseCreator,
    ) { }

    /**
     * @throws ResumeResponseCreatorException
     * @throws NonUniqueResultException
     * @throws AccessDeniedToSwiperResumeException если не существует TargetVacancy
     *  у этого юзера
     */
    public function createResumeListForSwiper(
        User $user,
        SwiperResumeListParamsDto $swiperParamsDto,
    ): array {
        // пройтись по таблице релевантности и получить все резюме для конкретной вакансии которые
        //  - не имеют свайпов от конкретного пользователя в таблице matches
        //  - ограниченны лимитом параметра limit
        //  - не свайпнуто компанией

        try {
            $vacancy = $this->vacancyRepository->getVacancyByIdAndUserIdForResumeSwiper(
                $swiperParamsDto->getTargetVacancy(),
                $user->getId()
            );
        } catch (NoResultException $exception) {
            throw new AccessDeniedToSwiperResumeException(
                sprintf(
                    'У юзера с ID: %1$d не найдена TargetVacancy c ID: %2$d',
                    $user->getId(),
                    $swiperParamsDto->getTargetVacancy(),
                ),
                0,
                $exception
            );
        }

        if (empty($vacancy['vacancySkills'])) {
            throw new SwiperResumeLogicException(sprintf(
                'Для targetVacancy с ID: %d не задано ни одного скилла',
                $swiperParamsDto->getTargetVacancy()
            ));
        }

        $vacancy['skills'] = explode(SeparatorInterface::CONCAT_SEP_1, $vacancy['vacancySkills']);

        $swipedResumeIds = $this->resumeVacancyMatchRepository->getSwipedResumesIdsByVacancyId(
            $swiperParamsDto->getTargetVacancy()
        );

        $initResumeId = null;
        if ($swiperParamsDto->getInitResume() !== null) {
            $initResume   = $this->resumeRepository->getResumeByUid($swiperParamsDto->getInitResume());
            $initResumeId = $initResume?->getId();
        }

        $isInitResumeShow = false;
        if ($initResumeId !== null && $swiperParamsDto->getInitResume() !== null) {
            if (in_array($initResumeId, $swipedResumeIds, false)) {
                $swipedResumeIds = array_diff($swipedResumeIds, [$initResumeId]);
            }
            $isInitResumeShow = true;
        }

        $resumeIds = $this->resumeVacancyRelevanceRepository->getVacancyRelevantedResumesIds(
            $swiperParamsDto,
            $swipedResumeIds
        );

        if (
            $isInitResumeShow
            && !in_array($initResumeId, $resumeIds, false)
        ) {
            $resumeIds[] = $initResumeId;
        }

        if (!empty($resumeIds)) {
            $resumeList = $this->resumeRepository->getResumeListDataForSwiper(
                $resumeIds,
                $swiperParamsDto->getTargetVacancy(),
                $swiperParamsDto->getLanguageId()
            );

            if ($isInitResumeShow) {
                $resumeListNew = [];
                foreach ($resumeList as $resumeItemTmp) {
                    if ((int) $resumeItemTmp['id'] === $swiperParamsDto->getInitResume()) {
                        $resumeItemNew = $resumeItemTmp;
                    } else {
                        $resumeListNew[] = $resumeItemTmp;
                    }
                }
                if (!empty($resumeItemNew)) {
                    array_unshift($resumeListNew, $resumeItemNew);
                    $resumeList = $resumeListNew;
                }
            }

            foreach ($resumeList as &$resumeItem) {
                $resumeItem['workExperience'] = null; // доделать подсчет опыта работы из ResumeExperience
                $resumeItem['skills']         = BaseSwiperUtils::formatSkillsWithLevels(
                    $resumeItem['resumeSkills'],
                    $vacancy['skills']
                );
                $resumeItem['parking']        = $resumeItem['parkingId'] !== null ? [
                    'id'    => $resumeItem['parkingId'],
                    'value' => $resumeItem['parkingName'],
                ] : null;

                $resumeItem['birthday']  = ResumeDbDataParser::formatDate(
                    $resumeItem['birthday']
                );

                $resumeItem['desiredDevelopmentMethodologies'] =
                    (!empty($resumeItem['desiredDevelopmentMethodologies']))
                        ? explode(
                            SeparatorInterface::CONCAT_SEP_2,
                            $resumeItem['desiredDevelopmentMethodologies']
                        )
                        : [];

                $resumeItem['schedules'] = (!empty($resumeItem['schedules']))
                    ? explode(SeparatorInterface::CONCAT_SEP_2, $resumeItem['schedules'])
                    : [];
                unset($resumeItem['resumeSkills'], $resumeItem['parkingId'], $resumeItem['parkingName']);

                // Добавление контактных данных и сопроводительного письма
                // для резюме, запрошенного компанией по ID, если у компании
                // есть доступ
                $resumeItemUid = $resumeItem['id'];

                if (
                    $isInitResumeShow
                    && $resumeItemUid === $swiperParamsDto->getInitResume()
                    && $user->getUserCategory()?->getId() === UserCategory::ID_COMPANY
                ) {
                    $usersTariffPlanIds = $this->tariffPlanRepository
                        ->findUsersActiveTariffPlanIds($user->getId()); // ошибка здесь! это uid а не id!

                    $isSuitableTariffPlan = false;
                    foreach ($usersTariffPlanIds as $tariffPlanId) {
                        if ($tariffPlanId >= TariffPlan::ID_TEST_INTERN) {
                            $isSuitableTariffPlan = true;
                            break;
                        }
                    }

                    if (!$isSuitableTariffPlan) {
                        $resumeItem['customErrorCode']
                            = CustomException::SWIPE_RESUME_COMPANY_DONT_HAVE_SUITABLE_TARIFF;
                    } else {
                        try {
                            $match = $this->resumeVacancyMatchRepository
                                ->findResumeVacancyMatchByResumeIdVacancyIdAndUserCompanyId(
                                    $initResumeId,
                                    $swiperParamsDto->getTargetVacancy(),
                                    $user->getId(),
                                );
                        } catch (NonUniqueResultException $exception) {
                            throw new SwiperResumeLogicException(
                                sprintf(
                                    'Обнаружен дубль в ResumeVacancyMatch для '.
                                    'резюме с ID: %1$d, вакансии с ID: %2$d, '.
                                    'пользователя-компании с ID: %3$d',
                                    $initResumeId,
                                    $swiperParamsDto->getTargetVacancy(),
                                    $user->getId(),
                                ),
                                0,
                                $exception
                            );
                        }

                        if (
                            !(
                                $match !== null
                                && $match->getUserCompanyLike() === true
                                && $match->getUserPersonalLike() === true
                            )
                        ) {
                            $resumeItem['customErrorCode']
                                = CustomException::SWIPE_RESUME_COMPANY_DONT_HAVE_MATCH;
                        } else {
                            $resumeItem['contacts'] = $this->resumeResponseCreator
                                ->createContactsData(
                                    $initResumeId,
                                    $swiperParamsDto->getLanguageId()
                                );

                            if ($match->getCoverLetter() !== null) {
                                $resumeItem['coverLetter'] = $match->getCoverLetter();
                            }
                        }
                    }
                }
            }
        }

        return $resumeList ?? [];
    }
}
