<?php

namespace Tests\Feature\Companies;

use App\Events\JobListingRemovedByModerator;
use App\Models\JobReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CompanyDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_company(): void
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

        $this->actingAs($user)->delete(route('companies.destroy', $company))
            ->assertRedirect(route('companies.index'));

        $this->delete(route('companies.destroy', $company))->assertNotFound();
        $this->assertModelMissing($company);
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

    public function test_user_cannot_delete_another_users_company(): void
    {
        $owner = User::factory()->employer()->create();
        $anotherUser = User::factory()->employer()->create();

        $company = $owner->companies()->create([
            'name' => 'Private Company',
        ]);

        $this->actingAs($anotherUser)
            ->delete(route('companies.destroy', $company))
            ->assertNotFound();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'user_id' => $owner->id,
            'name' => 'Private Company',
        ]);
    }

    public function test_guest_cannot_delete_company(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $this->delete(route('companies.destroy', $company))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
        ]);
    }
}
