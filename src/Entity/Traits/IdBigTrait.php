<?php
declare(strict_types = 1);

namespace App\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\DBAL\Types\Types;

trait IdBigTrait
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Column(name: 'id', type: Types::BIGINT)]
    protected int $id;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): IdBigTrait
    {
        $this->id = $id;

        return $this;
    }
}
