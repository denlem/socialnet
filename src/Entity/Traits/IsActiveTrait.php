<?php
declare(strict_types = 1);

namespace App\Entity\Traits;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

trait IsActiveTrait
{
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => 0])]
    protected bool $isActive = false;

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

        return $this;
    }
}
