<?php
declare(strict_types = 1);

namespace App\Service\Swiper;

use App\Constants\ResumeVacancyRelevance as SwiperConstants;
use Entity\SkillCategory;
use Interfaces\SeparatorInterface;

class BaseSwiperUtils
{
    /**
     * Релевантность в данном случае - это доля присутствия элементов первого массива во втором.
     *  - Если все элементы первого массива полностью присутствуют во втором - релевантность = 100%
     *  - Если элементы первого массива частично присутствуют во втором - релевантность
     *    это доля присутствующих элементов от всего числа элементов первого массива
     *  - Если первый массив пустой,  то релевантность равна 100%
     *  - Если второй массив пустой, а первый не пустой, - релевантность = 0%
     */
    public static function compareArraysRelevance(?array $firstArray, ?array $secondArray): float
    {
        if (empty($firstArray)) {
            return 100;
        }
        if (empty($secondArray)) {
            return 0;
        }

        $relevantItem = 0;
        foreach ($firstArray as $element) {
            if (\in_array($element, $secondArray)) {
                $relevantItem++;
            }
        }

        return round($relevantItem / \count($firstArray), 2) * 100;
    }

    public static function formatSkills(?string $skillsString): ?array
    {
        if ($skillsString === null) {
            return null;
        }

        $skills[SwiperConstants::SOFT_SKILL_NAME] = self::parseSkillsData(
            $skillsString,
            SkillCategory::SOFT_SKILL_TYPE
        );
        $skills[SwiperConstants::HARD_SKILL_NAME] = self::parseSkillsData(
            $skillsString,
            SkillCategory::HARD_SKILL_TYPE
        );
        $skills[SwiperConstants::TOOL_NAME]       = self::parseSkillsData(
            $skillsString,
            SkillCategory::TOOL_TYPE
        );

        return $skills;
    }

    private static function parseSkillsData(?string $string, int $skillCategoryType): ?array
    {
        if ($string === null) {
            return null;
        }

        $collectionOfStrings = \explode(\App\Interfaces\SeparatorInterface::CONCAT_SEP_2, $string);

        foreach ($collectionOfStrings as $stringElementsSet) {
            $stringElementsValues = \explode(SeparatorInterface::CONCAT_SEP_1, $stringElementsSet);
            if (\is_array($stringElementsValues)
                && \count($stringElementsValues) === 2
                && (int) $stringElementsValues[1] === $skillCategoryType
            ) {
                $result[] = (int) $stringElementsValues[0];
            }
        }

        return $result ?? null;
    }

    public static function formatSkillsWithLevels(?string $skillsString, array $vacancySkills): ?array
    {
        if ($skillsString === null) {
            return null;
        }

        $skills[SwiperConstants::SOFT_SKILL_NAME] = self::parseSkillsWithLevelsData(
            $skillsString,
            SkillCategory::SOFT_SKILL_TYPE,
            $vacancySkills
        );
        $skills[SwiperConstants::HARD_SKILL_NAME] = self::parseSkillsWithLevelsData(
            $skillsString,
            SkillCategory::HARD_SKILL_TYPE,
            $vacancySkills
        );
        $skills[SwiperConstants::TOOL_NAME]       = self::parseSkillsWithLevelsData(
            $skillsString,
            SkillCategory::TOOL_TYPE,
            $vacancySkills
        );

        return $skills;
    }

    private static function parseSkillsWithLevelsData(
        ?string $string,
        int $skillCategoryType,
        array $vacancySkills
    ): ?array {
        if ($string === null) {
            return null;
        }

        $collectionOfStrings = \explode(\App\Interfaces\SeparatorInterface::CONCAT_SEP_2, $string);

        foreach ($collectionOfStrings as $stringElementsSet) {
            $stringElementsValues = \explode(SeparatorInterface::CONCAT_SEP_1, $stringElementsSet);
            if (\is_array($stringElementsValues)
                && \count($stringElementsValues) === 4
                && (int) $stringElementsValues[3] === $skillCategoryType
            ) {
                $result[] = [
                    'skill' => $stringElementsValues[2],
                    'level' => (int) $stringElementsValues[1],
                    'isSame' => \in_array((int) $stringElementsValues[0], $vacancySkills)
                ];
            }
        }

        return $result ?? null;
    }

    public static function formatSkillsVacancy(?string $skillsString, array $resumeSkills): ?array
    {
        if ($skillsString === null) {
            return null;
        }

        $skills[SwiperConstants::SOFT_SKILL_NAME] = self::parseSkillsVacancyData(
            $skillsString,
            SkillCategory::SOFT_SKILL_TYPE,
            $resumeSkills
        );
        $skills[SwiperConstants::HARD_SKILL_NAME] = self::parseSkillsVacancyData(
            $skillsString,
            SkillCategory::HARD_SKILL_TYPE,
            $resumeSkills
        );
        $skills[SwiperConstants::TOOL_NAME]       = self::parseSkillsVacancyData(
            $skillsString,
            SkillCategory::TOOL_TYPE,
            $resumeSkills
        );

        return $skills;
    }

    private static function parseSkillsVacancyData(?string $string, int $skillCategoryType, array $resumeSkills): ?array
    {
        if ($string === null) {
            return null;
        }

        $collectionOfStrings = \explode(\App\Interfaces\SeparatorInterface::CONCAT_SEP_2, $string);

        foreach ($collectionOfStrings as $stringElementsSet) {
            $stringElementsValues = \explode(SeparatorInterface::CONCAT_SEP_1, $stringElementsSet);
            if (\is_array($stringElementsValues)
                && \count($stringElementsValues) === 3
                && (int) $stringElementsValues[2] === $skillCategoryType
            ) {
                $result[] = [
                    'id'     => (int) $stringElementsValues[0],
                    'skill'  => $stringElementsValues[1],
                    'isSame' => \in_array((int) $stringElementsValues[0], $resumeSkills)
                ];
            }
        }

        return $result ?? null;
    }
}
