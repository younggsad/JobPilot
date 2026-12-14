<?php

namespace Tests\Feature\Jobs;

use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\WorkplaceType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JobDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_job(): void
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

        Livewire::actingAs($user)
            ->test('pages::jobs.show', ['job' => $job])
            ->call('delete')
            ->assertRedirect(route('jobs.index'));

        $this->assertDatabaseMissing('job_listings', [
            'id' => $job->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_job(): void
    {
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();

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
            ->get(route('jobs.show', $job))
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

        $this->get(route('jobs.show', $job))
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
