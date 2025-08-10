<?php
declare(strict_types = 1);

namespace App\Entity\Traits;


use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

trait PublishedTrait
{
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => 0])]
    protected bool $isPublished = false;


    public function isPublished(): bool
    {
        return $this->isPublished;
    }

    public function setIsPublished(bool $isPublished): self
    {
        $this->isPublished = $isPublished;

        return $this;
    }

}
