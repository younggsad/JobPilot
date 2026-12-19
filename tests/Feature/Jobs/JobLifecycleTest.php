<?php

namespace Tests\Feature\Jobs;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_can_publish_and_close_own_job(): void
    {
        $employer = User::factory()->employer()->create();
        $job = $this->createJob($employer, JobStatus::Draft);

        $this->get(route('careers.show', $job))->assertNotFound();

        Livewire::actingAs($employer)
            ->test('pages::jobs.show', ['job' => $job])
            ->call('publish')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'status' => JobStatus::Published->value,
        ]);

        $this->get(route('careers.index'))->assertOk()->assertSee($job->title);
        $this->get(route('careers.show', $job))->assertOk();

        Livewire::actingAs($employer)
            ->test('pages::jobs.show', ['job' => $job->refresh()])
            ->call('close')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'status' => JobStatus::Closed->value,
        ]);

        $this->get(route('careers.index'))->assertOk()->assertDontSee($job->title);
        $this->get(route('careers.show', $job))->assertNotFound();
    }

    #[DataProvider('invalidTransitions')]
    public function test_employer_cannot_perform_invalid_status_transition(JobStatus $status, string $action): void
    {
        $employer = User::factory()->employer()->create();
        $job = $this->createJob($employer, $status);

        Livewire::actingAs($employer)
            ->test('pages::jobs.show', ['job' => $job])
            ->call($action)
            ->assertForbidden();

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
    }

    public function test_job_owner_without_employer_role_cannot_publish_or_close_job(): void
    {
        $employee = User::factory()->employee()->create();
        $draft = $this->createJob($employee, JobStatus::Draft);
        $published = $this->createJob($employee, JobStatus::Published);

        $this->assertTrue(Gate::forUser($employee)->denies('publish', $draft));
        $this->assertTrue(Gate::forUser($employee)->denies('close', $published));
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
