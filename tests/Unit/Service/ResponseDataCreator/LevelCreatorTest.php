<?php
declare(strict_types = 1);

namespace App\Tests\Unit\Service\ResponseDataCreator;

use App\Repository\LevelRepository;
use App\Service\ResponseDataCreator\LevelCreator;
use PHPUnit\Framework\TestCase;

final class LevelCreatorTest extends TestCase
{
    private LevelRepository $repo;

    private LevelCreator    $creator;

    protected function setUp(): void
    {
        $this->repo    = $this->createMock(LevelRepository::class);
        $this->creator = new LevelCreator($this->repo);
    }

    public function testCreateLevelDataReturnsStructuredArray(): void
    {
        // Подготовим уровни так, как их возвращает репозиторий
        $levels = [
            [
                'id' => 1,
                'title' => 'Novice',
                'description' => 'Start here',
                'levelPointsValue' => 0,
                'imageMidUrl' => null,
                'imageSmallUrl' => null,
            ],
            [
                'id' => 2,
                'title' => 'Apprentice',
                'description' => 'Keep going',
                'levelPointsValue' => 100,
                'imageMidUrl' => null,
                'imageSmallUrl' => null,
            ],
            [
                'id' => 3,
                'title' => 'Master',
                'description' => 'Top tier',
                'levelPointsValue' => 200,
                'imageMidUrl' => null,
                'imageSmallUrl' => null,
            ],
        ];

        $this->repo
            ->expects($this->once())
            ->method('getLevels')
            ->willReturn($levels);

        // Берём число очков между вторым и третьим уровнем
        $result = $this->creator->createLevelData(120);

        // Базовая структура
        self::assertIsArray($result, 'Level data must be an array');
        self::assertArrayHasKey('percentageProgress', $result, 'Expected key "percentageProgress"');
        self::assertArrayHasKey('userLevelPoints', $result, 'Expected key "userLevelPoints"');

        self::assertIsArray($result);
        self::assertArrayHasKey('id', $result);
        self::assertArrayHasKey('title', $result);
        self::assertArrayHasKey('levelPointsValue', $result);

        self::assertIsNumeric($result['userLevelPoints']);
        self::assertIsNumeric($result['percentageProgress']);
        self::assertEquals(120, (int)$result['userLevelPoints']);
        self::assertEquals(20, (int)$result['percentageProgress']);
    }

//    public function testCreateLevelDataReturnsStructuredArray(): void
//    {
//        // Код LevelCreator в архиве неполный, поэтому фиксируем общий контракт результата.
//        $result = $this->creator->createLevelData(120);
//
//        self::assertIsArray($result, 'Level data must be an array');
//        self::assertArrayHasKey('percentageProgress', $result, 'Expected key "current"');
////        self::assertArrayHasKey('progress', $result, 'Expected key "progress"');
//    }
}