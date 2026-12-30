<?php

namespace Tests\Feature\EmployerApplications;

use App\Actions\EmployerApplication\CreateEmployerApplication;
use App\Dto\EmployerApplication\EmployerApplicationData;
use App\Enums\EmployerApplicationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateEmployerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_second_queue_write_failure_rolls_back_both_channels_and_application(): void
    {
        config(['queue.default' => 'database']);
        $user = User::factory()->employee()->create();
        $submit = fn () => app(CreateEmployerApplication::class)->execute($user, new EmployerApplicationData('Acme'));
        $queued = 0;
        Event::listen(JobQueued::class, function () use (&$queued): void {
            if (++$queued === 2) {
                throw new \RuntimeException('Queue unavailable');
            }
        });

        try {
            $submit();
            $this->fail('The second job should fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Queue unavailable', $exception->getMessage());
        }

        $this->assertDatabaseCount('employer_applications', 0);
        $this->assertDatabaseCount('jobs', 0);
        $submit();
        $this->assertDatabaseCount('employer_applications', 1);
        $this->assertDatabaseCount('jobs', 2);
    }

    public function test_separate_queue_connection_waits_for_commit(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.connection' => 'other']);
        $this->assertTrue((new EmployerApplicationReceived(1, 'Acme'))->afterCommit);
    }

    public function test_losing_verified_access_prevents_submission(): void
    {
        $user = User::factory()->employee()->create();
        $user->fresh()->forceFill(['email_verified_at' => null])->save();

        $this->expectException(ValidationException::class);
        app(CreateEmployerApplication::class)->execute($user, new EmployerApplicationData(
            companyName: 'Acme',
            companyWebsite: null,
            description: 'Software development company.',
        ));
    }

    public function test_it_creates_an_employer_application_with_pending_status(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $application = app(CreateEmployerApplication::class)->execute($user, new EmployerApplicationData(
            companyName: 'Acme Inc.',
            companyWebsite: 'https://example.com',
            description: 'Software development company.',
        ));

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
            app(CreateEmployerApplication::class)->execute($user, new EmployerApplicationData(
                companyName: 'Another Company',
            ));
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

        app(CreateEmployerApplication::class)->execute($user, new EmployerApplicationData(
            companyName: 'Another Company',
        ));
    }

    public function test_it_allows_a_new_application_after_rejection(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Rejected,
        ]);

        $application = app(CreateEmployerApplication::class)->execute($user, new EmployerApplicationData(
            companyName: 'Another Company',
        ));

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

        app(CreateEmployerApplication::class)->execute($staleUser, new EmployerApplicationData(
            companyName: 'Another Company',
        ));
    }

    public function test_admin_and_blocked_employee_cannot_apply(): void
    {
        Notification::fake();
        $employee = User::factory()->employee()->create();
        $employee->fresh()->forceFill(['blocked_at' => now()])->save();
        foreach ([$employee, User::factory()->admin()->create()] as $user) {
            try {
                app(CreateEmployerApplication::class)->execute($user, new EmployerApplicationData('Acme'));
                $this->fail('An ineligible user submitted an application.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('role', $exception->errors());
            }
        }
        $this->assertDatabaseCount('employer_applications', 0);
        Notification::assertNothingSent();
    }
}
