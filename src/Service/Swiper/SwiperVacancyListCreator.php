<?php
declare(strict_types = 1);

namespace App\Service\Swiper;

use App\Exception\Swiper\Vacancy\ClientErrorSwiperVacancyException;
use App\Service\Media\MediaImageDataCreator;
use App\Service\ResponseDataCreator\Utils\BaseDbDataParser;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use DTO\SwiperVacancyListParamsDto;
use Entity\Media\Media;
use Entity\UserCategory;
use Entity\Vacancy;
use Repository\ResumeRepository;
use Repository\ResumeVacancyMatchRepository;
use Repository\ResumeVacancyRelevanceRepository;
use Repository\VacancyRepository;
use Interfaces\SeparatorInterface;
use RuntimeException;
use function in_array;

class SwiperVacancyListCreator
{
    public function __construct(
        private readonly ResumeVacancyRelevanceRepository $resumeVacancyRelevanceRepository,
        private readonly ResumeVacancyMatchRepository $resumeVacancyMatchRepository,
        private readonly VacancyRepository $vacancyRepository,
        private readonly ResumeRepository $resumeRepository,
        private readonly EntityManagerInterface $em,
        private readonly MediaImageDataCreator $mediaImageDataCreator,
    ) {
    }

    /**
     * @throws ORMException при createVacancyListForDefaultCase
     * @throws ClientErrorSwiperVacancyException при createVacancyListForDefaultCase
     */
    public function createVacancyListForSwiper(
        SwiperVacancyListParamsDto $swiperParamsDto,
        ?int $userCategoryId
    ): array {
        if ($userCategoryId === UserCategory::ID_COMPANY) {
            return $this->createVacancyListWithOwnCompanyVacancy($swiperParamsDto);
        } else {
            return $this->createVacancyListForDefaultCase($swiperParamsDto);
        }
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function createVacancyListWithOwnCompanyVacancy(
        SwiperVacancyListParamsDto $swiperParamsDto
    ): array {
        return [
            $this->createVacancyData(
                $this->vacancyRepository->getVacancyForSwiperVacanciesOwnCompanyVacancyMode(
                    $swiperParamsDto->getInitVacancy(),
                    $swiperParamsDto->getLanguageId(),
                ),
                []
            )
        ];
    }

    /**
     * @throws ORMException при em->getReference
     * @throws ClientErrorSwiperVacancyException если не передан targetResume
     */
    private function createVacancyListForDefaultCase(SwiperVacancyListParamsDto $swiperParamsDto): array
    {
        // пройтись по таблице релеванс и получить все вакансии для конкретной вакансии которые
        //  - не имеют свайпов от конкретного пользователя с  в таблице matches
        //  - ограниченны лимитом параметра limit
        //  - не свайпнуто компанией

        if ($swiperParamsDto->getTargetResume() === null) {
            throw new ClientErrorSwiperVacancyException(
                'Не передан параметр targetResume. Отсутствие targetResume '.
                'допустимо только в режиме просмотра собственной вакансии.'
            );
        }

        $resume = $this->resumeRepository->getResumeByUidForVacancySwiper(
            $swiperParamsDto->getTargetResume(),
            $swiperParamsDto->getLanguageId(),
        );

        $resume['resumeSkills'] = (string) $resume['resumeSkills'];
        $resume['skills']       = explode(SeparatorInterface::CONCAT_SEP_1, $resume['resumeSkills']);

        if ($resume['id'] === null) {
            throw new RuntimeException('Ошибка! Такого резюме не существует');
        }
        $targetResumeId = $resume['id'];

        $swipedVacanciesIds = $this->resumeVacancyMatchRepository->getSwipedVacanciesIdsByResumeId(
            $targetResumeId
        );

        $isInitVacancyShow = false;
        if (
            $swiperParamsDto->getInitVacancy() !== null
            && $this->em->getReference(Vacancy::class, $swiperParamsDto->getInitVacancy()) !== null
        ) {
            if (in_array(
                $swiperParamsDto->getInitVacancy(),
                $swipedVacanciesIds
            )) {
                $swipedVacanciesIds = array_diff($swipedVacanciesIds, [$swiperParamsDto->getInitVacancy()]);
            }
            $isInitVacancyShow = true;
        }

        $vacanciesIds = $this->resumeVacancyRelevanceRepository->getResumeRelevantedVacanciesIds(
            $swiperParamsDto,
            $targetResumeId,
            $swipedVacanciesIds
        );

        if (
            $isInitVacancyShow
            && !in_array($swiperParamsDto->getInitVacancy(), $vacanciesIds, false)
        ) {
            $vacanciesIds[] = $swiperParamsDto->getInitVacancy();
        }


        if (!empty($vacanciesIds)) {
            $vacancyList = $this->vacancyRepository->getVacancyListDataForSwiper(
                $vacanciesIds,
                $targetResumeId,
                $swiperParamsDto->getLanguageId()
            );

            if ($isInitVacancyShow) {
                $vacancyListNew = [];
                foreach ($vacancyList as $vacancyItemTmp) {
                    if ((int) $vacancyItemTmp['id'] === $swiperParamsDto->getInitVacancy()) {
                        $vacancyItemNew = $vacancyItemTmp;

                        // Добавляем данные о лайке и супер-лайке
                        $targetResumeWithInitVacancyMatch = $this
                            ->resumeVacancyMatchRepository
                            ->findResumeVacancyMatch(
                                $targetResumeId,
                                $vacancyItemTmp['id']
                            );

                        $vacancyItemNew['like'] = $targetResumeWithInitVacancyMatch
                            ?->getUserPersonalLike();

                        $vacancyItemNew['superLike'] = (bool) $targetResumeWithInitVacancyMatch
                            ?->getCoverLetter();
                        // Конец добавления данных о лайке и супер-лайке
                    } else {
                        $vacancyListNew[] = $vacancyItemTmp;
                    }
                }
                if (!empty($vacancyItemNew)) {
                    array_unshift($vacancyListNew, $vacancyItemNew);
                    $vacancyList = $vacancyListNew;
                }
            }

            foreach ($vacancyList as &$vacancyItem) {
                $vacancyItem = $this->createVacancyData(
                    $vacancyItem,
                    $resume['skills']
                );
            }
        }

        return $vacancyList ?? [];
    }

    /**
     * @param $resumeSkills - скиллы резюме для сравнения со скиллами в вакансии
     */
    private function createVacancyData(array $vacancyItem, $resumeSkills): array
    {
        $vacancyItem['skills'] = BaseSwiperUtils::formatSkillsVacancy(
            $vacancyItem['vacancySkills'],
            $resumeSkills
        );

        $vacancyItem['parking'] = $vacancyItem['parkingId'] !== null ? [
            'id' => $vacancyItem['parkingId'],
            'value' => $vacancyItem['parkingName'],
        ] : null;

        $vacancyItem['selectionStages'] = BaseDbDataParser::parseBaseStringDataCollection(
            $vacancyItem['selectionStages'],
            'name'
        );

        if (array_key_exists('companyProjectImageId', $vacancyItem)) {
            $vacancyItem['img'] = $vacancyItem['companyProjectImageId'] !== null ?
                $this->mediaImageDataCreator->getImageData(
                    $vacancyItem['companyProjectImageId'],
                    [
                        Media::FORMAT_COMPANY_PROJECT_MATCH_JOBS_ALL,
                    ]
                )
                : null;

            unset($vacancyItem['companyProjectImageId']);
        }

        $vacancyItem['schedules'] = (!empty($vacancyItem['schedules']))
            ? explode(SeparatorInterface::CONCAT_SEP_2, $vacancyItem['schedules'])
            : [];

        $vacancyItem['vacancyRegistrationsAtWorks'] = (!empty($vacancyItem['vacancyRegistrationsAtWorks']))
            ? explode(SeparatorInterface::CONCAT_SEP_2, $vacancyItem['vacancyRegistrationsAtWorks'])
            : [];

        $vacancyItem['professionLevels'] = (!empty($vacancyItem['professionLevels']))
            ? explode(SeparatorInterface::CONCAT_SEP_2, $vacancyItem['professionLevels'])
            : [];

        unset($vacancyItem['vacancySkills'], $vacancyItem['parkingId'], $vacancyItem['parkingName']);
        return $vacancyItem;
    }
}
