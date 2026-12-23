<?php

namespace Tests\Feature\Jobs;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_jobs_page(): void
    {
        $user = User::factory()->employer()->create();

        $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $this->actingAs($user)
            ->get(route('jobs.index'))
            ->assertOk();
    }

    public function test_guest_cannot_view_jobs_page(): void
    {
        $this->get(route('jobs.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_see_only_their_own_jobs(): void
    {
        $user = User::factory()->employer()->create();
        $anotherUser = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $anotherCompany = $anotherUser->companies()->create([
            'name' => 'Private Company',
        ]);

        $company->jobs()->create([
            'title' => 'My PHP Job',
            'description' => 'My job description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        $anotherCompany->jobs()->create([
            'title' => 'Another User Job',
            'description' => 'Private job description.',
            'employment_type' => 'contract',
            'workplace_type' => 'hybrid',
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('My PHP Job')
            ->assertSee('Acme Corporation')
            ->assertDontSee('Another User Job')
            ->assertDontSee('Private Company');
    }

    public function test_empty_jobs_page_is_accessible(): void
    {
        $user = User::factory()->employer()->create();

        $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $this->actingAs($user)
            ->get(route('jobs.index'))
            ->assertOk();
    }
}
