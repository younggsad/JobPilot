<?php

namespace Tests\Feature\Jobs;

use App\Dto\Job\JobData;
use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\UserRole;
use App\Enums\WorkplaceType;
use App\Models\Job;
use App\Models\User;
use App\Services\Job\UpdateJobService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class UpdateJobServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_actor_can_move_a_draft_without_an_authenticated_session(): void
    {
        $actor = User::factory()->employer()->create();
        $job = $this->draft($actor);
        $target = $actor->companies()->create(['name' => 'Target']);

        $updated = $this->app->make(UpdateJobService::class)->execute($actor, $job, $this->data($target->id));

        $this->assertTrue($updated->is($job));
        $this->assertSame('Backend Developer', $updated->title);
        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'company_id' => $target->id,
            'title' => 'Backend Developer',
            'status' => 'draft',
        ]);
    }

    #[DataProvider('accountChanges')]
    public function test_stale_actor_cannot_update_after_losing_access(array $changes): void
    {
        $actor = User::factory()->employer()->create();
        $job = $this->draft($actor);
        User::query()->findOrFail($actor->id)->forceFill($changes)->save();

        $this->expectException(AuthorizationException::class);
        $this->attemptUpdate($actor, $job, $job->company_id);
    }

    public static function accountChanges(): array
    {
        return [
            'employee' => [['role' => UserRole::Employee]],
            'admin' => [['role' => UserRole::Admin]],
            'unverified email' => [['email_verified_at' => null]],
            'blocked account' => [['blocked_at' => '2025-01-01 00:00:00']],
        ];
    }

    #[DataProvider('unavailableCompanies')]
    public function test_unavailable_source_prevents_moving_to_an_owned_company(bool $blocked): void
    {
        $actor = User::factory()->employer()->create();
        $target = $actor->companies()->create(['name' => 'Target']);
        $job = $this->draft($blocked ? $actor : User::factory()->employer()->create());
        if ($blocked) {
            $job->company()->update(['blocked_at' => now()]);
        }

        $this->expectException(AuthorizationException::class);
        $this->attemptUpdate($actor, $job, $target->id);
    }

    #[DataProvider('unavailableCompanies')]
    public function test_actor_cannot_move_a_draft_to_an_unavailable_target(bool $blocked): void
    {
        $actor = User::factory()->employer()->create();
        $job = $this->draft($actor);
        $owner = $blocked ? $actor : User::factory()->employer()->create();
        $target = $owner->companies()->create(['name' => 'Target']);
        if ($blocked) {
            $target->forceFill(['blocked_at' => now()])->save();
        }

        $this->expectException(ModelNotFoundException::class);
        $this->attemptUpdate($actor, $job, $target->id);
    }

    public static function unavailableCompanies(): array
    {
        return [
            'another employer owns the company' => [false],
            'own company is blocked' => [true],
        ];
    }

    public function test_stale_draft_cannot_be_moved_after_publication(): void
    {
        $actor = User::factory()->employer()->create();
        $job = $this->draft($actor);
        $target = $actor->companies()->create(['name' => 'Target']);
        Job::query()->whereKey($job)->update(['status' => JobStatus::Published]);

        $this->expectException(ValidationException::class);
        $this->attemptUpdate($actor, $job, $target->id);
    }

    public function test_changes_are_rolled_back_if_an_exception_occurs_after_update(): void
    {
        $actor = User::factory()->employer()->create();
        $job = $this->draft($actor);
        $target = $actor->companies()->create(['name' => 'Target']);
        Job::updated(static function (): void {
            throw new RuntimeException('Failed after update');
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed after update');
        $this->attemptUpdate($actor, $job, $target->id);
    }

    private function attemptUpdate(User $actor, Job $job, int $companyId): void
    {
        $before = Job::query()->findOrFail($job->id)->getAttributes();

        try {
            $this->app->make(UpdateJobService::class)->execute($actor, $job, $this->data($companyId));
        } finally {
            $this->assertSame($before, $job->refresh()->getAttributes());
        }
    }

    private function draft(User $owner): Job
    {
        $company = $owner->companies()->create(['name' => 'Source']);

        return $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Build APIs.',
            'employment_type' => EmploymentType::FullTime,
            'workplace_type' => WorkplaceType::Remote,
            'status' => JobStatus::Draft,
        ]);
    }

    private function data(int $companyId): JobData
    {
        return new JobData(
            companyId: $companyId,
            title: 'Backend Developer',
            description: 'Maintain APIs.',
            location: null,
            employmentType: EmploymentType::Contract,
            workplaceType: WorkplaceType::Remote,
            salaryMin: null,
            salaryMax: null,
            currency: null,
        );
    }
}
