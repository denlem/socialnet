<?php
declare(strict_types = 1);

namespace App\Service\Swiper;

use Entity\User;
use Repository\ResumeRepository;

class LeftColumnResumesCreator
{
    public function __construct(
        private readonly ResumeRepository $resumeRepository
    ) {
    }

    public function getResumesForLeftColumn(User $user, int $languageId): ?array
    {
         return $this->resumeRepository
            ->findActiveResumesByUserId(
                $user->getId(),
                $languageId,
            );
    }
}
