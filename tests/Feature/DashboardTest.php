<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('Apply for permission to publish jobs.')
            ->assertDontSee('Review applications for your jobs.')
            ->assertDontSee('Manage your company profiles.')
            ->assertDontSee('Review requests for employer access.');
    }

    public function test_employer_dashboard_shows_employer_actions(): void
    {
        $this->actingAs(User::factory()->employer()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Manage your company profiles.')
            ->assertSee('Create and manage your job listings.')
            ->assertSee('Review applications for your jobs.')
            ->assertSee(route('incoming-applications.index'))
            ->assertDontSee('Review requests for employer access.');
    }

    public function test_admin_dashboard_shows_review_actions(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Review requests for employer access.')
            ->assertDontSee('Review applications for your jobs.')
            ->assertDontSee('Manage your company profiles.');
    }
}
