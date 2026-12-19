<?php

namespace Tests\Feature\Jobs;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JobShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_job_page(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $job = $company->jobs()->create([
            'title' => 'Senior PHP Developer',
            'description' => 'Develop backend applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee($job->title)
            ->assertSee($job->description)
            ->assertSee('Salary not specified')
            ->assertSee($company->name);
    }

    public function test_guest_cannot_view_job_page(): void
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
    }

    public function test_closing_job_dismisses_confirmation_modal(): void
    {
        $user = User::factory()->employer()->create();
        $company = $user->companies()->create(['name' => 'Acme Corporation']);
        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'published',
        ]);

        Livewire::actingAs($user)
            ->test('pages::jobs.show', ['job' => $job])
            ->call('close')
            ->assertDispatched('modal-close', name: 'close-job');

        $this->assertDatabaseHas('job_listings', ['id' => $job->id, 'status' => 'closed']);
    }

    public function test_user_cannot_view_another_users_job(): void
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
            ->get(route('jobs.show', $job))
            ->assertForbidden();
    }
}
