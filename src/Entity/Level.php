<?php
declare(strict_types = 1);

namespace App\Entity;

use App\Entity\Traits\DescriptionTrait;
use App\Entity\Traits\IdTrait;
use App\Entity\Traits\TitleTrait;
use App\Repository\LevelRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'level')]
#[ORM\Entity(repositoryClass: LevelRepository::class)]
class Level
{
    use IdTrait;
    use TitleTrait;
    use DescriptionTrait;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $imageUrl         = null;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $imageMidUrl      = null;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    private ?string $imageSmallUrl    = null;

    #[ORM\Column(type: Types::INTEGER, nullable: false, options: ['default' => 0])]
    private int     $levelPointsValue = 0;

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(?string $imageUrl): Level
    {
        $this->imageUrl = $imageUrl;

        return $this;
    }

    public function getImageMidUrl(): ?string
    {
        return $this->imageMidUrl;
    }

    public function setImageMidUrl(?string $imageMidUrl): Level
    {
        $this->imageMidUrl = $imageMidUrl;

        return $this;
    }

    public function getImageSmallUrl(): ?string
    {
        return $this->imageSmallUrl;
    }

    public function setImageSmallUrl(?string $imageSmallUrl): Level
    {
        $this->imageSmallUrl = $imageSmallUrl;

        return $this;
    }

    public function getLevelPointsValue(): int
    {
        return $this->levelPointsValue;
    }

    public function setLevelPointsValue(int $levelPointsValue): Level
    {
        $this->levelPointsValue = $levelPointsValue;

        return $this;
    }
}