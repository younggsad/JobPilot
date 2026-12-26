<?php

namespace App\Dto\Job;

use App\Enums\EmploymentType;
use App\Enums\WorkplaceType;

final readonly class CreateJobDto
{
    public function __construct(
        public int $companyId,
        public string $title,
        public string $description,
        public ?string $location,
        public EmploymentType $employmentType,
        public WorkplaceType $workplaceType,
        public ?int $salaryMin,
        public ?int $salaryMax,
        public ?string $currency,
    ) {}

    /**
     * @param  array{
     *     company_id: int|string, title: string, description: string, location?: string|null,
     *     employment_type: string, workplace_type: string, salary_min?: int|string|null,
     *     salary_max?: int|string|null, currency?: string|null, salary_not_specified?: bool
     * }  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            companyId: (int) $data['company_id'],
            title: $data['title'],
            description: $data['description'],
            location: $data['location'] ?? null,
            employmentType: EmploymentType::from($data['employment_type']),
            workplaceType: WorkplaceType::from($data['workplace_type']),
            salaryMin: isset($data['salary_min']) ? (int) $data['salary_min'] : null,
            salaryMax: isset($data['salary_max']) ? (int) $data['salary_max'] : null,
            currency: $data['currency'] ?? null,
        );
    }
}
