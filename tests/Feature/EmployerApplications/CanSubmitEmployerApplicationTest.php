<?php

namespace Tests\Feature\EmployerApplications;

use App\Enums\EmployerApplicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanSubmitEmployerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_applications_can_submit_an_employer_application(): void
    {
        $user = User::factory()->employee()->create();

        $this->assertTrue($user->canSubmitEmployerApplication());
    }

    public function test_user_with_pending_application_cannot_submit_another_application(): void
    {
        $user = User::factory()->employee()->create();

        $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->assertFalse($user->canSubmitEmployerApplication());
    }

    public function test_user_with_approved_application_cannot_submit_another_application(): void
    {
        $user = User::factory()->employee()->create();

        $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Approved,
        ]);

        $this->assertFalse($user->canSubmitEmployerApplication());
    }

    public function test_user_with_rejected_application_can_submit_a_new_application(): void
    {
        $user = User::factory()->employee()->create();

        $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Rejected,
        ]);

        $this->assertTrue($user->canSubmitEmployerApplication());
    }
}
