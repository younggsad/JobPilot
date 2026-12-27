<?php

namespace Tests\Feature\Jobs;

use App\Dto\Job\CreateJobDto;
use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\WorkplaceType;
use App\Models\User;
use App\Repositories\Interfaces\JobRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobRepositoryTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('salaryRanges')]
    public function test_create_draft_persists_the_job_for_the_selected_company(
        ?int $minimum,
        ?int $maximum,
        ?string $currency,
    ): void {
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        $data = new CreateJobDto(
            companyId: $company->id,
            title: 'PHP Developer',
            description: 'Build APIs.',
            location: 'Warsaw',
            employmentType: EmploymentType::FullTime,
            workplaceType: WorkplaceType::Hybrid,
            salaryMin: $minimum,
            salaryMax: $maximum,
            currency: $currency,
        );

        $repository = $this->app->make(JobRepositoryInterface::class);
        $job = $repository->createDraft($company, $data);

        $this->assertSame(JobStatus::Draft, $job->status);
        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'company_id' => $company->id,
            'title' => 'PHP Developer',
            'description' => 'Build APIs.',
            'location' => 'Warsaw',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'salary_min' => $minimum,
            'salary_max' => $maximum,
            'currency' => $currency,
            'status' => 'draft',
        ]);
    }

    public static function salaryRanges(): array
    {
        return [
            'zero minimum' => [0, 5000, 'EUR'],
            'unspecified salary' => [null, null, null],
        ];
    }
}
