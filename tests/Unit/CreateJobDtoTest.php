<?php

namespace Tests\Unit;

use App\Dto\Job\CreateJobDto;
use App\Enums\EmploymentType;
use App\Enums\WorkplaceType;
use PHPUnit\Framework\TestCase;

class CreateJobDtoTest extends TestCase
{
    public function test_it_maps_only_job_fields_and_converts_validated_values_to_their_types(): void
    {
        $dto = CreateJobDto::fromValidated([
            'company_id' => '42',
            'title' => 'PHP Developer',
            'description' => 'Build APIs.',
            'location' => 'Warsaw',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'salary_not_specified' => false,
            'salary_min' => '3000',
            'salary_max' => '5000',
            'currency' => 'EUR',
            'status' => 'published',
            'user_id' => 7,
        ]);

        $this->assertSame(42, $dto->companyId);
        $this->assertSame('PHP Developer', $dto->title);
        $this->assertSame('Build APIs.', $dto->description);
        $this->assertSame('Warsaw', $dto->location);
        $this->assertSame(EmploymentType::FullTime, $dto->employmentType);
        $this->assertSame(WorkplaceType::Hybrid, $dto->workplaceType);
        $this->assertSame(3000, $dto->salaryMin);
        $this->assertSame(5000, $dto->salaryMax);
        $this->assertSame('EUR', $dto->currency);
        $fields = get_object_vars($dto);
        $this->assertArrayNotHasKey('status', $fields);
        $this->assertArrayNotHasKey('userId', $fields);
        $this->assertArrayNotHasKey('salaryNotSpecified', $fields);
    }

    public function test_zero_salary_amounts_remain_integers(): void
    {
        $dto = CreateJobDto::fromValidated([
            'company_id' => 1,
            'title' => 'Intern',
            'description' => 'Learn PHP.',
            'employment_type' => 'internship',
            'workplace_type' => 'remote',
            'salary_min' => '0',
            'salary_max' => '0',
            'currency' => 'EUR',
        ]);

        $this->assertSame(0, $dto->salaryMin);
        $this->assertSame(0, $dto->salaryMax);
    }

    public function test_unspecified_salary_and_missing_location_remain_null(): void
    {
        $dto = CreateJobDto::fromValidated([
            'company_id' => 1,
            'title' => 'PHP Developer',
            'description' => 'Build APIs.',
            'employment_type' => 'contract',
            'workplace_type' => 'remote',
            'salary_not_specified' => true,
            'salary_min' => null,
            'salary_max' => null,
            'currency' => null,
        ]);

        $this->assertNull($dto->location);
        $this->assertNull($dto->salaryMin);
        $this->assertNull($dto->salaryMax);
        $this->assertNull($dto->currency);
    }
}
