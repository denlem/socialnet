<?php

namespace App\Service\ResponseDataCreator;

use App\Constants\Separators;
use App\Repository\GoalStageRepository;

class GoalStagesResponseCreator
{
    public function __construct(private GoalStageRepository $goalStageRepository)
    {
    }

    public function createGoalStagesData(int $goalId): array
    {
        $goalStages = $this->goalStageRepository->getGoalStagesByGoalId($goalId);

        foreach ($goalStages as &$goalStage) {
            $goalStage['goalSteps'] = $this->parseBaseStringDataCollection($goalStage['goalSteps']);
        }

        return $goalStages;
    }

    public static function parseBaseStringDataCollection(?string $string): ?array
    {
        if ($string === null) {
            return null;
        }

        $collectionOfStrings = \explode(Separators::CONCAT_SEP_2, $string);

        foreach ($collectionOfStrings as $stringElementsSet) {
            $stringElementsValues = \explode(Separators::CONCAT_SEP_1, $stringElementsSet);
            if (\is_array($stringElementsValues) && \count($stringElementsValues) === 4) {
                $result[] = [
                    'id'          => (int) $stringElementsValues[0],
                    'isDone'      => $stringElementsValues[1],
                    'title'       => $stringElementsValues[2],
                    'description' => $stringElementsValues[3]
                ];
            }
        }

        return $result ?? null;
    }
}