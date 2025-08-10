<?php
declare(strict_types = 1);

namespace App\DataFixtures;

use App\Entity\GoalGroup;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Doctrine\ORM\Mapping\ClassMetadata;

final class GoalGroupFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Отключаем генерацию ID для этой сущности
        /** @var ClassMetadata $metadata */
        $metadata = $manager->getClassMetadata(GoalGroup::class);
        $metadata->setIdGeneratorType(ClassMetadata::GENERATOR_TYPE_NONE);

        $groups = [
            ['id' => 1, 'name' => 'Бизнес',    'isActive' => true],
            ['id' => 2, 'name' => 'Наука',     'isActive' => true],
            ['id' => 3, 'name' => 'Искусство', 'isActive' => true],
        ];

        foreach ($groups as $data) {
            $goalGroup = new GoalGroup();

            // Прямо выставляем id
            $refId = new \ReflectionProperty(GoalGroup::class, 'id');
            $refId->setAccessible(true);
            $refId->setValue($goalGroup, $data['id']);

            $goalGroup->setName($data['name']);
            $goalGroup->setIsActive($data['isActive']);

            $manager->persist($goalGroup);
        }

        $manager->flush();
    }
}
