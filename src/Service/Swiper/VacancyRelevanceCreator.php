<?php
declare(strict_types = 1);

namespace App\Service\Swiper;

use Doctrine\ORM\EntityManagerInterface;
use Entity\Resume;
use Entity\ResumeVacancyRelevance;
use App\Constants\ResumeVacancyRelevance as SwiperConstants;
use Entity\SkillCategory;
use Entity\Vacancy;
use Repository\ResumeRepository;
use Repository\ResumeVacancyRelevanceRepository;
use Repository\VacancyRepository;
use Interfaces\SeparatorInterface;

class VacancyRelevanceCreator
{
    public function __construct(
        readonly private ResumeRepository $resumeRepository,
        readonly private VacancyRepository $vacancyRepository,
        readonly private ResumeVacancyRelevanceRepository $resumeVacancyRelevanceRepository,
        readonly private EntityManagerInterface $em,
    ) {
    }

    /**
     *  Делает обход всех резюме и расчет релевантности с выбранной вакансией
     *   - по названии профессии
     *   - уровня профессии
     *   - хард скилов
     *   - общую релевантность
     *   - Сохраняет данные в массив вакансий
     *  Удаляет текущие релевантные записи в БД
     *  Сохраняет в БД новые релевантные пары текущего резюме со всеми вакансиями
     *     *
     *
     */
    public function createVacancyRelevances(int $vacancyId): ?true
    {
        $vacancy = $this->vacancyRepository->getVacancyForRelevances($vacancyId);

        if ($vacancy['id'] === null) {
            return null;
        }
        $vacancy['skills'] = BaseSwiperUtils::formatSkills($vacancy['vacancySkills']);

        $vacancyProfessionLevels = explode(
            SeparatorInterface::CONCAT_SEP_2,
            $vacancy['professionLevels']
        );

        $resumeList = $this->resumeRepository->getResumeListForRelevances();

        if (empty($resumeList)) {
            return null;
        }

        foreach ($resumeList as &$resume) {
            $resume['skills']              = BaseSwiperUtils::formatSkills($resume['resumeSkills']);
            $resume['professionRelevance'] = ($resume['professionId'] === $vacancy['professionId']) ? 40 : 0;
            if ($vacancyProfessionLevels !== null) {
                $resume['professionLevelRelevance'] = (\in_array(
                    $resume['professionLevel'],
                    $vacancyProfessionLevels
                )) ? 10 : 0;
            } else {
                $resume['professionLevelRelevance'] = 10;
            }

            if (!empty($resume['skills'][SwiperConstants::SOFT_SKILL_NAME]) &&
                !empty($vacancy['skills'][SwiperConstants::SOFT_SKILL_NAME])) {
                $resume['softSkillRelevance'] = BaseSwiperUtils::compareArraysRelevance(
                    $resume['skills'][SwiperConstants::SOFT_SKILL_NAME],
                    $vacancy['skills'][SwiperConstants::SOFT_SKILL_NAME]
                );
            } else {
                $resume['softSkillRelevance'] = 0;
            }

            $resume['softSkillRelevance'] *= SwiperConstants::SOFT_SKILL_KOEFFICIENT;

            if (!empty($resume['skills'][SwiperConstants::HARD_SKILL_NAME]) &&
                !empty($vacancy['skills'][SwiperConstants::HARD_SKILL_NAME])) {
                $resume['hardSkillRelevance'] = BaseSwiperUtils::compareArraysRelevance(
                    $resume['skills'][SwiperConstants::HARD_SKILL_NAME],
                    $vacancy['skills'][SwiperConstants::HARD_SKILL_NAME]
                );
            } else {
                $resume['hardSkillRelevance'] = 0;
            }

            $resume['hardSkillRelevance'] *= SwiperConstants::HARD_SKILL_KOEFFICIENT;

            if (!empty($resume['skills'][SwiperConstants::TOOL_NAME]) &&
                !empty($vacancy['skills'][SwiperConstants::TOOL_NAME])) {
                $resume['toolsRelevance'] = BaseSwiperUtils::compareArraysRelevance(
                    $vacancy['skills'][SwiperConstants::TOOL_NAME],
                    $resume['skills'][SwiperConstants::TOOL_NAME],
                );
            } else {
                $resume['toolsRelevance'] = 0;
            }

            $resume['toolsRelevance'] *= SwiperConstants::TOOLS_KOEFFICIENT;

            $resume['mainRelevance'] =
                $resume['professionRelevance']
                + $resume['professionLevelRelevance']
                + $resume['softSkillRelevance']
                + $resume['hardSkillRelevance']
                + $resume['toolsRelevance'];
        }

        // Удалить все релевантные записи
        $this->resumeVacancyRelevanceRepository->clearRelevanceByVacancyId($vacancyId);

        // Массово добавить записи которые в этом
        // TODO: В будущем надо сделать порциальную загрузку в БД
        //   в расчете на много тысяч вакансий, когда текущий способ может не сработать
        foreach ($resumeList as $resumeForInsert) {
            $resumeEntity = (new ResumeVacancyRelevance())
                ->setResume($this->em->getReference(Resume::class, $resumeForInsert['id']))
                ->setVacancy($this->em->getReference(Vacancy::class, $vacancyId))
                ->setProfessionRelevance($resumeForInsert['professionRelevance'])
                ->setProfessionLevelRelevance($resumeForInsert['professionLevelRelevance'])
                ->setSoftSkillRelevance($resumeForInsert['softSkillRelevance'])
                ->setHardSkillRelevance($resumeForInsert['hardSkillRelevance'])
                ->setToolsRelevance($resumeForInsert['toolsRelevance'])
                ->setMainRelevance($resumeForInsert['mainRelevance']);

            $this->em->persist($resumeEntity);
        }

        $this->em->flush();

        return true;
    }
}
