<?php
declare(strict_types = 1);

namespace App\Entity;

use App\Entity\Traits\IdTrait;
use App\Repository\CountryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'country')]
#[ORM\Entity(repositoryClass: CountryRepository::class)]
#[ORM\Index(name: 'alpha2_code_idx', columns: ['alpha2_code'])]
class Country
{
    use IdTrait;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $name       = null;

    #[ORM\Column(type: Types::STRING, length: 200, nullable: true)]
    private ?string $nameEng    = null;

    #[ORM\Column(type: Types::STRING, length: 6, nullable: true)]
    private ?string $alpha2Code = null;

    #[ORM\Column(type: Types::STRING, length: 3, nullable: true)]
    private ?string $alpha3Code = null;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $imageUrl   = null;

    public function __toString(): string
    {
        return $this->name ?? '';
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): Country
    {
        $this->name = $name;

        return $this;
    }

    public function getNameEng(): ?string
    {
        return $this->nameEng;
    }

    public function setNameEng(?string $nameEng): Country
    {
        $this->nameEng = $nameEng;

        return $this;
    }

    public function getAlpha2Code(): ?string
    {
        return $this->alpha2Code;
    }

    public function setAlpha2Code(?string $alpha2Code): Country
    {
        $this->alpha2Code = $alpha2Code;

        return $this;
    }

    public function getAlpha3Code(): ?string
    {
        return $this->alpha3Code;
    }

    public function setAlpha3Code(?string $alpha3Code): Country
    {
        $this->alpha3Code = $alpha3Code;

        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(?string $imageUrl): Country
    {
        $this->imageUrl = $imageUrl;

        return $this;
    }
}
