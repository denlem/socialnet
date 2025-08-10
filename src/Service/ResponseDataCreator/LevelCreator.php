<?php
declare(strict_types = 1);

namespace App\Service\ResponseDataCreator;

use App\Repository\LevelRepository;

class LevelCreator
{
    public function __construct(
        private readonly LevelRepository $levelRepository,
    ) {
    }

    public function createLevelData(int $userLevelPoints): array
    {
        $levels = $this->levelRepository->getLevels();

        if ($userLevelPoints == 0) {
            $resultValue                       = $levels[0];
            $resultValue['percentageProgress'] = 0;
            $resultValue['userLevelPoints']    = 0;

            return $resultValue;
        }

        $levelPointCurrent = 0;
        $levelPointNext    = 0;
        foreach ($levels as $level) {
            if ($userLevelPoints <= $level['levelPointsValue']) {
                $levelPointNext = $level['levelPointsValue'];
                break;
            }
            $resultValue       = $level;
            $levelPointCurrent = $level['levelPointsValue'];
        }

        if (empty($resultValue)) {
            $lastKey            = array_key_last($levels);
            $resultValue        = $levels[$lastKey];
            $percentageProgress = 100;
        } else {
            $percentageProgress = round((($userLevelPoints - $levelPointCurrent) / ($levelPointNext - $levelPointCurrent)) * 100);
        }

        $resultValue['userLevelPoints']    = $userLevelPoints;
        $resultValue['percentageProgress'] = $percentageProgress;

        return $resultValue;
    }
}