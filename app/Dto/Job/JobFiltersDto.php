<?php

namespace App\Dto\Job;

use App\Enums\EmploymentType;
use App\Enums\WorkplaceType;

final readonly class JobFiltersDto
{
    public function __construct(
        public string $search,
        public string $location,
        public ?EmploymentType $employmentType,
        public ?WorkplaceType $workplaceType,
    ) {}

    public static function fromInput(
        string $search,
        string $location,
        string $employmentType,
        string $workplaceType,
    ): self {
        return new self(
            search: trim(mb_substr($search, 0, 100)),
            location: trim(mb_substr($location, 0, 100)),
            employmentType: EmploymentType::tryFrom($employmentType),
            workplaceType: WorkplaceType::tryFrom($workplaceType),
        );
    }
}
