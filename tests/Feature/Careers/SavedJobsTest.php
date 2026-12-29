<?php

namespace Tests\Feature\Careers;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use App\Services\SavedJob\RemoveSavedJobService;
use App\Services\SavedJob\SaveJobService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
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
            ->assertDontSee('title="Save job"', false)
            ->call('saveJob')
            ->assertSee('aria-pressed="true"', false)
            ->assertDontSee('title="Remove from saved jobs"', false)
            ->call('saveJob');

        $this->assertDatabaseCount('saved_jobs', 1);
        $this->assertDatabaseCount('job_applications', 0);

        $this->actingAs($employee)
            ->get(route('saved-jobs.index'))
            ->assertOk()
            ->assertSee('PHP Developer')
            ->assertSee(route('careers.show', $job));

        $this->get(route('careers.show', $job))
            ->assertOk()
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('View saved jobs');

        Livewire::actingAs($employee)
            ->test('pages::saved-jobs.index')
            ->call('remove', $job->id)
            ->assertNoRedirect()
            ->assertSee('No saved jobs yet');

        $this->assertDatabaseCount('saved_jobs', 0);
    }

    public function test_catalog_replays_the_same_command_without_reversing_it(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee)
            ->get(route('careers.index'))
            ->assertOk()
            ->assertSee('aria-label="Save job"', false)
            ->assertDontSee('title="Save job"', false)
            ->assertSee(route('careers.show', $job));

        Livewire::actingAs($employee)
            ->test('pages::careers.index')
            ->assertSee('wire:click="saveJob('.$job->id.')"', false)
            ->call('saveJob', $job->id)
            ->assertSee('wire:click="removeSavedJob('.$job->id.')"', false)
            ->assertNoRedirect()
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('aria-label="Save job"', false)
            ->assertDontSee('title="Remove from saved jobs"', false)
            ->call('saveJob', $job->id)
            ->assertSee('aria-pressed="true"', false)
            ->call('removeSavedJob', $job->id)
            ->call('removeSavedJob', $job->id)
            ->assertSee('aria-pressed="false"', false);

        $this->assertDatabaseCount('saved_jobs', 0);
        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_only_verified_employee_can_save(): void
    {
        $job = $this->createJob();

        Livewire::test('pages::careers.show', ['job' => $job])
            ->call('saveJob')
            ->assertForbidden();
        Livewire::test('pages::careers.index')
            ->call('saveJob', $job->id)
            ->assertForbidden();
        Livewire::test('pages::saved-jobs.index')->assertForbidden();

        foreach ([User::factory()->employer()->create(), User::factory()->admin()->create(), User::factory()->employee()->unverified()->create()] as $user) {
            Livewire::actingAs($user)
                ->test('pages::careers.show', ['job' => $job])
                ->call('saveJob')
                ->assertForbidden();

            Livewire::actingAs($user)
                ->test('pages::careers.index')
                ->call('saveJob', $job->id)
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

        Livewire::actingAs($employee)->test('pages::saved-jobs.index')
            ->call('remove', $job->id)
            ->call('remove', $job->id)
            ->assertSee('No saved jobs yet');
        $this->assertDatabaseCount('saved_jobs', 0);
    }

    public function test_repeated_removal_from_details_keeps_other_employees_bookmarks(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $other = User::factory()->employee()->create();
        $other->savedJobs()->attach($job);
        $employee->savedJobs()->attach($job);

        Livewire::actingAs($employee)->test('pages::careers.show', ['job' => $job])
            ->call('removeSavedJob')
            ->call('removeSavedJob')
            ->assertSee('aria-pressed="false"', false);

        $this->assertDatabaseCount('saved_jobs', 1);
        $this->assertDatabaseHas('saved_jobs', ['user_id' => $other->id, 'job_id' => $job->id]);
    }

    public static function commands(): array
    {
        return [[SaveJobService::class], [RemoveSavedJobService::class]];
    }

    #[DataProvider('commands')]
    public function test_services_recheck_employee_access_without_a_session(string $service): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $removing = $service === RemoveSavedJobService::class;
        if ($removing) {
            $employee->savedJobs()->attach($job);
        }
        User::query()->whereKey($employee)->update(['blocked_at' => now()]);

        try {
            app($service)->execute($employee, $job->id);
            $this->fail('A blocked employee cannot change saved jobs.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('saved_jobs', $removing ? 1 : 0);
        }
    }

    public static function hiddenJobs(): array
    {
        return ['blocked company' => [false], 'blocked employer' => [true]];
    }

    #[DataProvider('hiddenJobs')]
    public function test_a_hidden_job_cannot_be_saved_after_the_catalog_was_loaded(bool $blockEmployer): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $catalog = Livewire::actingAs($employee)->test('pages::careers.index');
        $blocked = $blockEmployer ? $job->company->user : $job->company;
        $blocked->forceFill(['blocked_at' => now()])->save();

        $catalog->call('saveJob', $job->id)->assertForbidden();
        $this->assertDatabaseCount('saved_jobs', 0);
    }

    public function test_job_closed_after_catalog_load_cannot_be_saved(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $catalog = Livewire::actingAs($employee)->test('pages::careers.index');

        $job->update(['status' => JobStatus::Closed]);

        $catalog->call('saveJob', $job->id)->assertForbidden();
        $this->assertDatabaseCount('saved_jobs', 0);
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
