<?php
declare(strict_types = 1);

namespace App\Service\Swiper;

use Entity\User;
use Repository\VacancyRepository;
use Interfaces\SeparatorInterface;

class LeftColumnVacanciesCreator
{
    public function __construct(
        private readonly VacancyRepository $vacancyRepository
    ) {
    }

    public function getVacanciesForLeftColumn(User $user, int $languageId): ?array
    {
        if ($user->getCompany() === null) {
            return null;
        }

        $vacancies = $this->vacancyRepository
            ->findActiveVacanciesByCompanyId(
                $user->getCompany()->getId(),
                $languageId,
            );

        foreach ($vacancies as &$vacancy) {
            if (!empty($vacancy['professionLevelNames'])) {
                $vacancy['professionLevelNames'] = explode(
                    SeparatorInterface::CONCAT_SEP_1,
                    $vacancy['professionLevelNames']
                );
            }
        }

        return $vacancies;
    }
}
