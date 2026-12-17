<?php

namespace Tests\Feature\EmployerApplications;

use App\Enums\EmployerApplicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployerApplicationShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_their_own_employer_application(): void
    {
        $user = User::factory()->create();

        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'company_website' => 'https://example.com',
            'description' => 'Software development company.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->actingAs($user)
            ->get(route('employer-applications.show', $application))
            ->assertOk()
            ->assertSee('Acme Inc.')
            ->assertSee('https://example.com')
            ->assertSee('Software development company.')
            ->assertSee('Pending');
    }

    public function test_user_cannot_view_another_users_employer_application(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $application = $anotherUser->employerApplications()->create([
            'company_name' => 'Private Company',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->actingAs($user)
            ->get(route('employer-applications.show', $application))
            ->assertNotFound();
    }

    public function test_guest_cannot_view_employer_application(): void
    {
        $user = User::factory()->create();

        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->get(route('employer-applications.show', $application))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_view_rejection_reason_and_reviewed_at(): void
    {
        $user = User::factory()->create();

        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Rejected,
            'rejection_reason' => 'Company information could not be verified.',
            'reviewed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('employer-applications.show', $application))
            ->assertOk()
            ->assertSee('Rejected')
            ->assertSee('Rejection reason')
            ->assertSee('Company information could not be verified.')
            ->assertSee('Reviewed at');
    }
}
