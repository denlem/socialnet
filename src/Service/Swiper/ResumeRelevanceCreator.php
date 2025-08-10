<?php
declare(strict_types = 1);

namespace App\Service\Swiper;

use Doctrine\ORM\EntityManagerInterface;
use Entity\Resume;
use Entity\ResumeVacancyRelevance;
use App\Constants\ResumeVacancyRelevance as SwiperConstants;
use Entity\Vacancy;
use Repository\ResumeRepository;
use Repository\ResumeVacancyRelevanceRepository;
use Repository\VacancyRepository;
use Interfaces\SeparatorInterface;

class ResumeRelevanceCreator
{
    public function __construct(
        readonly private ResumeRepository $resumeRepository,
        readonly private VacancyRepository $vacancyRepository,
        readonly private ResumeVacancyRelevanceRepository $resumeVacancyRelevanceRepository,
        readonly private EntityManagerInterface $em,
    ) {
    }

    /**
     *  Делает обход всех вакансий расчет релевантности с выбранным резюме
     *   - по названии профессии
     *   - уровня профессии
     *   - хард скилов
     *   - общую релевантность
     *   - Сохраняет данные в массив вакансий
     *  Удаляет текущие релевантные записи в БД
     *  Сохраняет в БД новые релевантные пары текущего резюме со всеми вакансиями
     *
     * @param int $resumeUid
     *
     * @return true|null
     *
     * @throws \Doctrine\ORM\Exception\ORMException
     */
    public function createResumeRelevances(int $resumeUid): ?true
    {
        $resume = $this->resumeRepository->getResumeForRelevances($resumeUid);
        if ($resume['id'] === null) {
            return null;
        }
        $resume['skills'] = BaseSwiperUtils::formatSkills($resume['resumeSkills']);

        $vacancies = $this->vacancyRepository->getVacancyListForRelevances();

        if (empty($vacancies)) {
            return null;
        }

        foreach ($vacancies as &$vacancy) {
            $vacancy['skills']              = BaseSwiperUtils::formatSkills($vacancy['vacancySkills']);
            $vacancy['professionRelevance'] = ($resume['professionId'] === $vacancy['professionId']) ? 40 : 0;
            if ($vacancy['professionLevels'] !== null) {
                $vacancyProfessionLevels             = explode(
                    SeparatorInterface::CONCAT_SEP_2,
                    $vacancy['professionLevels']
                );
                $vacancy['professionLevelRelevance'] = (\in_array(
                    $resume['professionLevel'],
                    $vacancyProfessionLevels
                )) ? 10 : 0;
            } else {
                $vacancy['professionLevelRelevance'] = 10;
            }

            if (!empty($resume['skills'][SwiperConstants::SOFT_SKILL_NAME]) &&
                !empty($vacancy['skills'][SwiperConstants::SOFT_SKILL_NAME])) {
                $vacancy['softSkillRelevance'] = BaseSwiperUtils::compareArraysRelevance(
                    $resume['skills'][SwiperConstants::SOFT_SKILL_NAME],
                    $vacancy['skills'][SwiperConstants::SOFT_SKILL_NAME]
                );
            } else {
                $vacancy['softSkillRelevance'] = 0;
            }

            $vacancy['softSkillRelevance'] *= SwiperConstants::SOFT_SKILL_KOEFFICIENT;

            if (!empty($resume['skills'][SwiperConstants::HARD_SKILL_NAME]) &&
                !empty($vacancy['skills'][SwiperConstants::HARD_SKILL_NAME])) {
                $vacancy['hardSkillRelevance'] = BaseSwiperUtils::compareArraysRelevance(
                    $resume['skills'][SwiperConstants::HARD_SKILL_NAME],
                    $vacancy['skills'][SwiperConstants::HARD_SKILL_NAME]
                );
            } else {
                $vacancy['hardSkillRelevance'] = 0;
            }

            $vacancy['hardSkillRelevance'] *= SwiperConstants::HARD_SKILL_KOEFFICIENT;

            if (!empty($resume['skills'][SwiperConstants::TOOL_NAME]) &&
                !empty($vacancy['skills'][SwiperConstants::TOOL_NAME])) {
                $vacancy['toolsRelevance'] = BaseSwiperUtils::compareArraysRelevance(
                    $vacancy['skills'][SwiperConstants::TOOL_NAME],
                    $resume['skills'][SwiperConstants::TOOL_NAME],
                );
            } else {
                $vacancy['toolsRelevance'] = 0;
            }

            $vacancy['toolsRelevance'] *= SwiperConstants::TOOLS_KOEFFICIENT;

            $vacancy['mainRelevance'] =
                $vacancy['professionRelevance']
                + $vacancy['professionLevelRelevance']
                + $vacancy['softSkillRelevance']
                + $vacancy['hardSkillRelevance']
                + $vacancy['toolsRelevance'];
        }

        // Удалить все релевантные записи
        $this->resumeVacancyRelevanceRepository->clearRelevanceByResumeId($resume['id']);

        // Массово добавить записи которые в этом
        // TODO: В будущем надо сделать порциальную загрузку в БД
        //   в расчете на много тысяч вакансий, когда текущий способ может не сработать
        foreach ($vacancies as $vacancyForInsert) {
            $vacancyEntity = (new ResumeVacancyRelevance())
                ->setResume($this->em->getReference(Resume::class, $resume['id']))
                ->setVacancy($this->em->getReference(Vacancy::class, $vacancyForInsert['id']))
                ->setProfessionRelevance($vacancyForInsert['professionRelevance'])
                ->setProfessionLevelRelevance($vacancyForInsert['professionLevelRelevance'])
                ->setSoftSkillRelevance($vacancyForInsert['softSkillRelevance'])
                ->setHardSkillRelevance($vacancyForInsert['hardSkillRelevance'])
                ->setToolsRelevance($vacancyForInsert['toolsRelevance'])
                ->setMainRelevance($vacancyForInsert['mainRelevance']);

            $this->em->persist($vacancyEntity);
        }

        $this->em->flush();

        return true;
    }
}
