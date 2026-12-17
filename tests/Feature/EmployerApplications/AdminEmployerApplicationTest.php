<?php

namespace Tests\Feature\EmployerApplications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEmployerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_employer_applications_index(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.employer-applications.index'))
            ->assertOk();
    }

    public function test_admin_can_view_employer_application_show_page(): void
    {
        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->employee()->create();

        $application = $applicant->employerApplications()->create([
            'company_name' => 'Acme Inc.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employer-applications.show', $application))
            ->assertOk();
    }

    public function test_employer_cannot_access_admin_employer_applications(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->get(route('admin.employer-applications.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.employer-applications.index'))
            ->assertRedirect(route('login'));
    }
}
