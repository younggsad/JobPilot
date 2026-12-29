<?php

namespace Tests\Feature\Jobs;

use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\WorkplaceType;
use App\Events\JobListingRemovedByModerator;
use App\Models\JobReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class JobDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_job(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'published',
        ]);

        $candidate = User::factory()->employee()->create();
        $candidate->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $candidate->savedJobs()->attach($job);
        $report = JobReport::query()->create([
            'user_id' => $candidate->id,
            'job_id' => $job->id,
            'job_title' => $job->title,
            'reason' => 'Misleading information.',
        ]);
        Event::fake([JobListingRemovedByModerator::class]);

        $this->actingAs($user)->delete(route('jobs.destroy', $job))
            ->assertRedirect(route('jobs.index'));

        $this->delete(route('jobs.destroy', $job))->assertNotFound();
        Event::assertNotDispatched(JobListingRemovedByModerator::class);
        $this->assertDatabaseMissing('job_applications', ['job_id' => $job->id]);
        $this->assertDatabaseMissing('saved_jobs', ['job_id' => $job->id]);
        $this->assertDatabaseHas('job_reports', [
            'id' => $report->id, 'job_id' => null, 'job_title' => $job->title, 'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('job_listings', [
            'id' => $job->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_job(): void
    {
        $owner = User::factory()->employer()->create();
        $anotherUser = User::factory()->employer()->create();

        $company = $owner->companies()->create([
            'name' => 'Private Company',
        ]);

        $job = $company->jobs()->create([
            'title' => 'Private Job',
            'description' => 'Private description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        $this->actingAs($anotherUser)
            ->delete(route('jobs.destroy', $job))
            ->assertForbidden();

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'title' => 'Private Job',
        ]);
    }

    public function test_guest_cannot_delete_job(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        $this->delete(route('jobs.destroy', $job))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
        ]);
    }

    public function test_deleting_company_also_deletes_its_jobs(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Inc.',
        ]);

        $job = $company->jobs()->create([
            'title' => 'Senior PHP Developer',
            'description' => 'Develop backend applications.',
            'employment_type' => EmploymentType::FullTime,
            'workplace_type' => WorkplaceType::Remote,
            'status' => JobStatus::Draft,
        ]);

        $company->delete();

        $this->assertDatabaseMissing('companies', [
            'id' => $company->id,
        ]);

        $this->assertDatabaseMissing('job_listings', [
            'id' => $job->id,
        ]);
    }
}
