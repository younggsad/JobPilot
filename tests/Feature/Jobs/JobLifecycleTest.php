<?php

namespace Tests\Feature\Jobs;

use App\Enums\JobStatus;
use App\Enums\UserRole;
use App\Models\Job;
use App\Models\User;
use App\Services\Job\CloseJobService;
use App\Services\Job\DeleteJobService;
use App\Services\Job\PublishJobService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_can_publish_and_close_own_job(): void
    {
        $employer = User::factory()->employer()->create();
        $company = $employer->companies()->create(['name' => 'Acme']);
        $this->actingAs($employer)->post(route('jobs.store'), [
            'company_id' => $company->id,
            'title' => 'Lifecycle test job',
            'description' => 'Job description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'salary_not_specified' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('jobs.index'));
        $job = $company->jobs()->sole();
        $this->assertSame(JobStatus::Draft, $job->status);

        $this->get(route('careers.show', $job))->assertNotFound();

        $this->patch(route('jobs.publish', $job))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.show', $job));

        $this->patch(route('jobs.publish', $job))->assertForbidden();

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'status' => JobStatus::Published->value,
        ]);

        $this->get(route('careers.index'))->assertOk()->assertSee($job->title);
        $this->get(route('careers.show', $job))->assertOk();

        $this->patch(route('jobs.close', $job))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.show', $job));

        $this->patch(route('jobs.close', $job))->assertForbidden();

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'status' => JobStatus::Closed->value,
        ]);

        $this->get(route('careers.index'))->assertOk()->assertDontSee($job->title);
        $this->get(route('careers.show', $job))->assertNotFound();

        $this->delete(route('jobs.destroy', $job))->assertRedirect(route('jobs.index'));
        $this->assertDatabaseMissing('job_listings', ['id' => $job->id]);
    }

    #[DataProvider('invalidTransitions')]
    public function test_employer_cannot_perform_invalid_status_transition(JobStatus $status, string $action): void
    {
        $employer = User::factory()->employer()->create();
        $job = $this->createJob($employer, $status);

        $this->actingAs($employer)->patch(route('jobs.'.$action, $job))->assertForbidden();

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'status' => $status->value,
        ]);
    }

    public static function invalidTransitions(): array
    {
        return [
            'publish a published job' => [JobStatus::Published, 'publish'],
            'publish a closed job' => [JobStatus::Closed, 'publish'],
            'close a draft' => [JobStatus::Draft, 'close'],
            'close a closed job' => [JobStatus::Closed, 'close'],
        ];
    }

    public function test_other_employer_cannot_publish_or_close_job(): void
    {
        $owner = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $draft = $this->createJob($owner, JobStatus::Draft);
        $published = $this->createJob($owner, JobStatus::Published);

        $this->assertTrue(Gate::forUser($otherEmployer)->denies('publish', $draft));
        $this->assertTrue(Gate::forUser($otherEmployer)->denies('close', $published));
        $this->assertCommandsForbidden($otherEmployer, $draft, $published);
    }

    public function test_job_owner_without_employer_role_cannot_publish_or_close_job(): void
    {
        $employee = User::factory()->employee()->create();
        $draft = $this->createJob($employee, JobStatus::Draft);
        $published = $this->createJob($employee, JobStatus::Published);

        $this->assertTrue(Gate::forUser($employee)->denies('publish', $draft));
        $this->assertTrue(Gate::forUser($employee)->denies('close', $published));
        $this->assertCommandsForbidden($employee, $draft, $published);
    }

    public function test_owner_cannot_modify_jobs_of_a_blocked_company(): void
    {
        $owner = User::factory()->employer()->create();
        $draft = $this->createJob($owner, JobStatus::Draft);
        $published = $this->createJob($owner, JobStatus::Published);
        $owner->companies()->update(['blocked_at' => now()]);

        $this->assertCommandsForbidden($owner, $draft, $published);
    }

    public function test_owner_can_run_job_services_without_an_authenticated_session(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner, JobStatus::Draft);

        $this->app->make(PublishJobService::class)->execute($owner, $job);
        $this->assertSame(JobStatus::Published, $job->refresh()->status);

        $this->app->make(CloseJobService::class)->execute($owner, $job);
        $this->assertSame(JobStatus::Closed, $job->refresh()->status);

        $this->app->make(DeleteJobService::class)->execute($owner, $job);
        $this->assertDatabaseMissing('job_listings', ['id' => $job->id]);
    }

    public static function deniedCommands(): iterable
    {
        foreach ([
            PublishJobService::class => JobStatus::Draft,
            CloseJobService::class => JobStatus::Published,
            DeleteJobService::class => JobStatus::Draft,
        ] as $service => $status) {
            foreach (['other owner', 'blocked company', 'moved job', 'blocked actor', 'unverified', 'employee'] as $reason) {
                yield class_basename($service).' '.$reason => [$service, $status, $reason];
            }
        }
    }

    /** @param class-string<PublishJobService|CloseJobService|DeleteJobService> $service */
    #[DataProvider('deniedCommands')]
    public function test_services_recheck_access_without_a_session(string $service, JobStatus $status, string $reason): void
    {
        $actor = User::factory()->employer()->create();
        $owner = $reason === 'other owner' ? User::factory()->employer()->create() : $actor;
        $job = $this->createJob($owner, $status);
        if ($reason === 'blocked company') {
            $job->company()->update(['blocked_at' => now()]);
        }
        if ($reason === 'moved job') {
            $target = $owner->companies()->create(['name' => 'New company']);
            Job::query()->whereKey($job)->update(['company_id' => $target->id]);
        }
        $changes = match ($reason) {
            'blocked actor' => ['blocked_at' => now()],
            'unverified' => ['email_verified_at' => null],
            'employee' => ['role' => UserRole::Employee],
            default => [],
        };
        if ($changes !== []) {
            User::query()->whereKey($actor)->update($changes);
        }

        $this->expectException(AuthorizationException::class);
        try {
            $this->app->make($service)->execute($actor, $job);
        } finally {
            $this->assertDatabaseHas('job_listings', ['id' => $job->id, 'status' => $status->value]);
        }
    }

    #[DataProvider('invalidTransitions')]
    public function test_services_recheck_the_stored_status_before_transition(JobStatus $status, string $action): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner, $action === 'publish' ? JobStatus::Draft : JobStatus::Published);
        Job::query()->whereKey($job)->update(['status' => $status]);
        $service = $action === 'publish' ? PublishJobService::class : CloseJobService::class;

        $this->expectException(AuthorizationException::class);
        try {
            $this->app->make($service)->execute($owner, $job);
        } finally {
            $this->assertDatabaseHas('job_listings', ['id' => $job->id, 'status' => $status->value]);
        }
    }

    private function assertCommandsForbidden(User $actor, Job $draft, Job $published): void
    {
        $this->actingAs($actor)->patch(route('jobs.publish', $draft))->assertForbidden();
        $this->patch(route('jobs.close', $published))->assertForbidden();
        $this->delete(route('jobs.destroy', $draft))->assertForbidden();

        $this->assertDatabaseHas('job_listings', ['id' => $draft->id, 'status' => 'draft']);
        $this->assertDatabaseHas('job_listings', ['id' => $published->id, 'status' => 'published']);
    }

    private function createJob(User $owner, JobStatus $status): Job
    {
        $company = $owner->companies()->create(['name' => 'Acme Corporation']);

        return $company->jobs()->create([
            'title' => 'Lifecycle test job',
            'description' => 'Job description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => $status,
        ]);
    }
}
