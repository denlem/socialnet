<?php
declare(strict_types = 1);

namespace App\Entity;

use App\Entity\Traits\IdTrait;
use App\Repository\RegionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'region')]
#[ORM\Entity(repositoryClass: RegionRepository::class)]
class Region
{
    use IdTrait;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $name    = null;

    #[ORM\Column(type: Types::STRING, length: 200, nullable: true)]
    private ?string $nameEng = null;

    public function __toString(): string
    {
        return $this->name ?? '';
    }

     public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): Region
    {
        $this->name = $name;

        return $this;
    }

    public function getNameEng(): ?string
    {
        return $this->nameEng;
    }

    public function setNameEng(?string $nameEng): Region
    {
        $this->nameEng = $nameEng;

        return $this;
    }
}
