<?php

namespace Tests\Feature\Jobs;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JobUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_edit_job_page(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Old description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('jobs.edit', $job))
            ->assertOk();
    }

    public function test_guest_cannot_view_edit_job_page(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Old description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        $this->get(route('jobs.edit', $job))
            ->assertRedirect(route('login'));
    }

    public function test_owner_can_update_job(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Old description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        Livewire::actingAs($user)
            ->test('pages::jobs.edit', ['job' => $job])
            ->set('title', 'Senior PHP Developer')
            ->set('description', 'Develop scalable Laravel applications.')
            ->set('location', 'Warsaw')
            ->set('employment_type', 'full_time')
            ->set('workplace_type', 'hybrid')
            ->set('salary_not_specified', false)
            ->set('salary_min', '5000')
            ->set('salary_max', '7000')
            ->set('currency', 'EUR')
            ->call('update')
            ->assertHasNoErrors()
            ->assertRedirect(route('jobs.show', $job));

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'company_id' => $company->id,
            'title' => 'Senior PHP Developer',
            'description' => 'Develop scalable Laravel applications.',
            'location' => 'Warsaw',
            'workplace_type' => 'hybrid',
            'salary_min' => '5000.00',
            'salary_max' => '7000.00',
            'currency' => 'EUR',
        ]);
    }

    public function test_owner_can_edit_other_fields_without_reentering_whole_salary(): void
    {
        $user = User::factory()->employer()->create();
        $company = $user->companies()->create(['name' => 'Acme Corporation']);
        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'salary_min' => 5000,
            'salary_max' => 7000,
            'currency' => 'EUR',
            'status' => 'draft',
        ]);

        Livewire::actingAs($user)
            ->test('pages::jobs.edit', ['job' => $job])
            ->assertSet('salary_min', '5000')
            ->assertSet('salary_max', '7000')
            ->set('title', 'Senior PHP Developer')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'title' => 'Senior PHP Developer',
            'salary_min' => '5000.00',
            'salary_max' => '7000.00',
        ]);
    }

    public function test_owner_can_clear_salary_range_when_editing_job(): void
    {
        $user = User::factory()->employer()->create();
        $company = $user->companies()->create(['name' => 'Acme Corporation']);
        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'salary_min' => '1000.00',
            'salary_max' => '2000.00',
            'currency' => 'EUR',
        ]);

        Livewire::actingAs($user)
            ->test('pages::jobs.edit', ['job' => $job])
            ->assertSet('salary_not_specified', false)
            ->set('salary_not_specified', true)
            ->call('update')
            ->assertHasNoErrors()
            ->assertRedirect(route('jobs.show', $job));

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'salary_min' => null,
            'salary_max' => null,
            'currency' => null,
        ]);

        Livewire::actingAs($user)
            ->test('pages::jobs.edit', ['job' => $job->fresh()])
            ->assertSet('salary_not_specified', true);
    }

    public function test_user_cannot_update_another_users_job(): void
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
            ->get(route('jobs.edit', $job))
            ->assertForbidden();

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'title' => 'Private Job',
        ]);
    }

    public function test_user_cannot_move_job_to_another_users_company(): void
    {
        $owner = User::factory()->employer()->create();
        $anotherUser = User::factory()->employer()->create();

        $company = $owner->companies()->create([
            'name' => 'Owner Company',
        ]);

        $anotherCompany = $anotherUser->companies()->create([
            'name' => 'Another Company',
        ]);

        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        Livewire::actingAs($owner)
            ->test('pages::jobs.edit', ['job' => $job])
            ->set('company_id', $anotherCompany->id)
            ->call('update')
            ->assertHasErrors([
                'company_id',
            ]);

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'company_id' => $company->id,
        ]);
    }
}
