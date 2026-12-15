<?php

namespace Tests\Feature\EmployerApplications;

use App\Actions\EmployerApplication\CreateEmployerApplication;
use App\Enums\EmployerApplicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateEmployerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_employer_application_with_pending_status(): void
    {
        $user = User::factory()->create();

        $application = app(CreateEmployerApplication::class)->execute($user, [
            'company_name' => 'Acme Inc.',
            'company_website' => 'https://example.com',
            'description' => 'Software development company.',
        ]);

        $this->assertDatabaseHas('employer_applications', [
            'id' => $application->id,
            'user_id' => $user->id,
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending->value,
        ]);
    }

    public function test_it_does_not_allow_a_second_pending_application(): void
    {
        $user = User::factory()->create();

        $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->expectException(ValidationException::class);

        app(CreateEmployerApplication::class)->execute($user, [
            'company_name' => 'Another Company',
        ]);
    }

    public function test_it_does_not_allow_a_new_application_after_approval(): void
    {
        $user = User::factory()->create();

        $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Approved,
        ]);

        $this->expectException(ValidationException::class);

        app(CreateEmployerApplication::class)->execute($user, [
            'company_name' => 'Another Company',
        ]);
    }

    public function test_it_allows_a_new_application_after_rejection(): void
    {
        $user = User::factory()->create();

        $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Rejected,
        ]);

        $application = app(CreateEmployerApplication::class)->execute($user, [
            'company_name' => 'Another Company',
        ]);

        $this->assertSame(
            EmployerApplicationStatus::Pending,
            $application->status
        );

        $this->assertDatabaseCount('employer_applications', 2);
    }
}
