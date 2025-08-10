<?php
declare(strict_types = 1);

namespace App\Util;

use App\Interfaces\StatDtoInterface;

/**
 * Конвертируем Dto в Json
 */
class StatDtoToArrayConverter
{
    private const NUMBER_OF_QUESTIONS_THAT_HAS_CORRECT_ANSWERS_NAME =
        'numberOfQuestionsThatHasCorrectAnswers';

    /**
     * Конвертируем.
     *
     * @param StatDtoInterface $dto
     *
     * @return array
     */
    public static function convert(StatDtoInterface $dto): array
    {
        $result = [];
        $class = new \ReflectionClass($dto);
        $properties = $class->getProperties();

        foreach ($properties as $property) {
            if ($property->getName() === self::NUMBER_OF_QUESTIONS_THAT_HAS_CORRECT_ANSWERS_NAME) {
                continue;
            }

            $property->setAccessible(true);
            $result[$property->getName()] = $property->getValue($dto);
        }

        return $result;
    }
}
