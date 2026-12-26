<?php

namespace Tests\Feature\Jobs;

use App\Dto\Job\CreateJobDto;
use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\UserRole;
use App\Enums\WorkplaceType;
use App\Models\Job;
use App\Models\User;
use App\Services\Job\CreateJobService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CreateJobServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_actor_can_create_a_draft_without_an_authenticated_session(): void
    {
        $actor = User::factory()->employer()->create();
        $company = $actor->companies()->create(['name' => 'Acme']);

        $job = $this->app->make(CreateJobService::class)->execute($actor, $this->data($company->id));

        $this->assertSame(JobStatus::Draft, $job->status);
        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'company_id' => $company->id,
            'status' => 'draft',
        ]);
    }

    #[DataProvider('unauthorizedActors')]
    public function test_company_ownership_alone_does_not_authorize_creation(array $attributes): void
    {
        $actor = User::factory()->employer()->create($attributes);
        $company = $actor->companies()->create(['name' => 'Acme']);

        $this->expectException(AuthorizationException::class);
        try {
            $this->app->make(CreateJobService::class)->execute($actor, $this->data($company->id));
        } finally {
            $this->assertDatabaseCount('job_listings', 0);
        }
    }

    public function test_a_stale_actor_cannot_create_a_draft_after_the_account_is_blocked(): void
    {
        $actor = User::factory()->employer()->create();
        $company = $actor->companies()->create(['name' => 'Acme']);
        User::query()->findOrFail($actor->id)->forceFill(['blocked_at' => now()])->save();

        $this->expectException(AuthorizationException::class);
        try {
            $this->app->make(CreateJobService::class)->execute($actor, $this->data($company->id));
        } finally {
            $this->assertDatabaseCount('job_listings', 0);
        }
    }

    public static function unauthorizedActors(): array
    {
        return [
            'employee' => [['role' => UserRole::Employee]],
            'admin' => [['role' => UserRole::Admin]],
            'unverified employer' => [['email_verified_at' => null]],
            'blocked employer' => [['blocked_at' => '2025-01-01 00:00:00']],
        ];
    }

    #[DataProvider('unavailableCompanies')]
    public function test_actor_with_an_available_company_cannot_use_another_or_blocked_company(bool $blocked): void
    {
        $actor = User::factory()->employer()->create();
        $actor->companies()->create(['name' => 'Available']);
        $owner = $blocked ? $actor : User::factory()->employer()->create();
        $selected = $owner->companies()->create(['name' => 'Selected']);
        if ($blocked) {
            $selected->forceFill(['blocked_at' => now()])->save();
        }

        $this->expectException(ModelNotFoundException::class);
        try {
            $this->app->make(CreateJobService::class)->execute($actor, $this->data($selected->id));
        } finally {
            $this->assertDatabaseCount('job_listings', 0);
        }
    }

    public static function unavailableCompanies(): array
    {
        return [
            'another employer owns the company' => [false],
            'own company is blocked' => [true],
        ];
    }

    public function test_creation_is_rolled_back_if_an_exception_occurs_after_insert(): void
    {
        $actor = User::factory()->employer()->create();
        $company = $actor->companies()->create(['name' => 'Acme']);
        Job::created(static function (): void {
            throw new RuntimeException('Failed after insert');
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed after insert');
        try {
            $this->app->make(CreateJobService::class)->execute($actor, $this->data($company->id));
        } finally {
            $this->assertDatabaseCount('job_listings', 0);
        }
    }

    private function data(int $companyId): CreateJobDto
    {
        return new CreateJobDto(
            companyId: $companyId,
            title: 'PHP Developer',
            description: 'Build APIs.',
            location: null,
            employmentType: EmploymentType::FullTime,
            workplaceType: WorkplaceType::Remote,
            salaryMin: null,
            salaryMax: null,
            currency: null,
        );
    }
}
