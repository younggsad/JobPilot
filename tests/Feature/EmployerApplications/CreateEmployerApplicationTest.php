<?php

namespace Tests\Feature\EmployerApplications;

use App\Actions\EmployerApplication\CreateEmployerApplication;
use App\Enums\EmployerApplicationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateEmployerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_employer_application_with_pending_status(): void
    {
        Notification::fake();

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

        Notification::assertSentTo(
            $user,
            EmployerApplicationReceived::class,
            function (EmployerApplicationReceived $notification) use ($application, $user): bool {
                return $notification->applicationId === $application->id
                    && $notification->companyName === 'Acme Inc.'
                    && $notification->via($user) === ['database', 'mail'];
            }
        );
    }

    public function test_it_does_not_allow_a_second_pending_application(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        try {
            app(CreateEmployerApplication::class)->execute($user, [
                'company_name' => 'Another Company',
            ]);
        } catch (ValidationException) {
            Notification::assertNothingSent();

            return;
        }

        $this->fail('Expected a ValidationException was not thrown.');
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
        Notification::fake();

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

    public function test_it_rechecks_the_current_role_from_the_database(): void
    {
        $user = User::factory()->employee()->create();
        $staleUser = User::query()->findOrFail($user->id);
        $user->role = UserRole::Employer;
        $user->save();

        $this->expectException(ValidationException::class);

        app(CreateEmployerApplication::class)->execute($staleUser, [
            'company_name' => 'Another Company',
        ]);
    }
}
