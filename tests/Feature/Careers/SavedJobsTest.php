<?php

namespace Tests\Feature\Careers;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SavedJobsTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_save_without_applying_and_remove_a_job(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();

        Livewire::actingAs($employee)
            ->test('pages::careers.show', ['job' => $job])
            ->assertSee('Save job')
            ->call('saveJob')
            ->assertSee('Remove from saved')
            ->call('saveJob');

        $this->assertDatabaseCount('saved_jobs', 1);
        $this->assertDatabaseCount('job_applications', 0);

        $this->actingAs($employee)
            ->get(route('saved-jobs.index'))
            ->assertOk()
            ->assertSee('PHP Developer');

        Livewire::actingAs($employee)
            ->test('pages::saved-jobs.index')
            ->call('remove', $job->id)
            ->assertSee('No saved jobs yet');

        $this->assertDatabaseCount('saved_jobs', 0);
    }

    public function test_only_verified_employee_can_save(): void
    {
        $job = $this->createJob();

        Livewire::test('pages::careers.show', ['job' => $job])
            ->call('saveJob')
            ->assertForbidden();
        Livewire::test('pages::saved-jobs.index')->assertForbidden();

        foreach ([User::factory()->employer()->create(), User::factory()->admin()->create(), User::factory()->employee()->unverified()->create()] as $user) {
            Livewire::actingAs($user)
                ->test('pages::careers.show', ['job' => $job])
                ->call('saveJob')
                ->assertForbidden();

            Livewire::actingAs($user)
                ->test('pages::saved-jobs.index')
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('saved-jobs.index'))
                ->assertStatus($user->isEmployee() ? 302 : 403);
        }

        $this->assertDatabaseCount('saved_jobs', 0);
    }

    public function test_saved_lists_and_removal_are_scoped_to_the_current_employee(): void
    {
        $job = $this->createJob();
        $owner = User::factory()->employee()->create();
        $other = User::factory()->employee()->create();
        $owner->savedJobs()->attach($job);

        $this->actingAs($other)
            ->get(route('saved-jobs.index'))
            ->assertOk()
            ->assertDontSee('PHP Developer');

        Livewire::actingAs($other)
            ->test('pages::saved-jobs.index')
            ->call('remove', $job->id);

        $this->assertDatabaseHas('saved_jobs', ['user_id' => $owner->id, 'job_id' => $job->id]);
    }

    public function test_job_closed_after_page_load_cannot_be_saved_but_existing_save_remains_visible(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $component = Livewire::actingAs($employee)->test('pages::careers.show', ['job' => $job]);

        $job->update(['status' => JobStatus::Closed]);

        $component->call('saveJob')->assertForbidden();
        $this->assertDatabaseCount('saved_jobs', 0);

        $job->update(['status' => JobStatus::Published]);
        $employee->savedJobs()->attach($job);
        $job->update(['status' => JobStatus::Closed]);

        $this->actingAs($employee)
            ->get(route('saved-jobs.index'))
            ->assertOk()
            ->assertSee('PHP Developer')
            ->assertSee('Closed')
            ->assertDontSee(route('careers.show', $job));

        $this->get(route('careers.show', $job))->assertNotFound();
    }

    public function test_deleting_job_cascades_to_saved_jobs(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $employee->savedJobs()->attach($job);

        $job->delete();

        $this->assertDatabaseCount('saved_jobs', 0);
    }

    public function test_deleting_employee_cascades_to_saved_jobs(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $employee->savedJobs()->attach($job);

        $employee->delete();

        $this->assertDatabaseCount('saved_jobs', 0);
        $this->assertDatabaseHas('job_listings', ['id' => $job->id]);
    }

    private function createJob(): Job
    {
        $company = User::factory()->employer()->create()->companies()->create(['name' => 'Acme']);

        return $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => JobStatus::Published,
        ]);
    }
}
