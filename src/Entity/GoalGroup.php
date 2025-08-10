<?php
declare(strict_types = 1);

namespace App\Entity;

use App\Entity\Traits\IdTrait;
use App\Entity\Traits\IsActiveTrait;
use App\Entity\Traits\NameTrait;
use App\Repository\GoalGroupRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'goal_group')]
#[ORM\Entity(repositoryClass: GoalGroupRepository::class)]
class GoalGroup
{
    use IdTrait;
    use NameTrait;
    use IsActiveTrait;
}