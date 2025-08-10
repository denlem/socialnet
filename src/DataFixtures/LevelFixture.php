<?php
declare(strict_types = 1);

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class LevelFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $conn = $manager->getConnection();

        $conn->executeStatement('DELETE FROM level');

        $conn->executeStatement(
            "
            INSERT INTO level (id, title, description, image_url, image_mid_url, image_small_url, level_points_value) VALUES
              (1,  'Мечтатель',          'только начинает формулировать желания и цели',                              NULL, '1.png',  '1.png',  0),
              (2,  'Планировщик',        'учится ставить измеримые цели и строить планы',                             NULL, '2.png',  '2.png',  5),
              (3,  'Действующий',        'перешёл от слов к регулярным действиям',                                    NULL, '3.png',  '3.png',  15),
              (4,  'Настойчивый',        'не отступает и не бросает начатое при первых трудностях',                   NULL, '4.png',  '4.png',  50),
              (5,  'Аналитик прогресса', 'отслеживает метрики, находит узкие места и корректирует курс',             NULL, '5.png',  '5.png',  100),
              (6,  'Стратег',            'достигает целей с умением и расчётом',                                      NULL, '6.png',  '6.png',  200),
              (7,  'Вдохновитель',       'мотивирует своим примером других',                                          NULL, '7.png',  '7.png',  500),
              (8,  'Мастер целей',       'уверенно реализует цели одну за другой',                                    NULL, '8.png',  '8.png',  1000),
              (9,  'Архитектор систем',  'выстраивает устойчивые привычки, методики и рабочие процессы',             NULL, '9.png',  '9.png',  2000),
              (10, 'Легенда Пути',       'признанный герой сообщества, символ упорства и успеха',                     NULL, '10.png', '10.png', 5000)
        "
        );
    }
}