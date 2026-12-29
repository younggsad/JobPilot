<?php

namespace Tests\Feature\Jobs;

use App\Dto\Job\JobData;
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
        $data = new JobData(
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

    #[DataProvider('jobUpdates')]
    public function test_update_persists_changes_without_changing_status(JobStatus $status, bool $move): void
    {
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        $target = $move ? $owner->companies()->create(['name' => 'Other']) : $company;
        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Build APIs.',
            'location' => 'Warsaw',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'salary_min' => 3000,
            'salary_max' => 5000,
            'currency' => 'EUR',
            'status' => $status,
        ]);
        $data = new JobData(
            companyId: $target->id,
            title: 'Backend Developer',
            description: 'Maintain APIs.',
            location: null,
            employmentType: EmploymentType::Contract,
            workplaceType: WorkplaceType::Remote,
            salaryMin: null,
            salaryMax: null,
            currency: null,
        );

        $this->app->make(JobRepositoryInterface::class)->update($job, $target, $data);

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'company_id' => $target->id,
            'title' => 'Backend Developer',
            'description' => 'Maintain APIs.',
            'location' => null,
            'employment_type' => 'contract',
            'workplace_type' => 'remote',
            'salary_min' => null,
            'salary_max' => null,
            'currency' => null,
            'status' => $status->value,
        ]);
    }

    public static function jobUpdates(): array
    {
        return [
            'move draft to another company' => [JobStatus::Draft, true],
            'keep published job with the same company' => [JobStatus::Published, false],
        ];
    }

    public static function salaryRanges(): array
    {
        return [
            'zero minimum' => [0, 5000, 'EUR'],
            'unspecified salary' => [null, null, null],
        ];
    }
}
