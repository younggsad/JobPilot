<?php

namespace Tests\Feature\EmployerApplications;

use App\Actions\EmployerApplication\ReviewEmployerApplication;
use App\Enums\EmployerApplicationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\EmployerApplicationReviewed;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReviewEmployerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_and_both_delivery_jobs_roll_back_together(): void
    {
        config(['queue.default' => 'database']);
        $admin = User::factory()->admin()->create();
        $user = User::factory()->employee()->create();
        $application = $user->employerApplications()->create([
            'company_name' => 'Acme',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        DB::beginTransaction();
        try {
            app(ReviewEmployerApplication::class)->execute($admin, $application, EmployerApplicationStatus::Approved);
            $this->assertDatabaseCount('jobs', 2);
            $this->assertSame(UserRole::Employer, $user->refresh()->role);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(UserRole::Employee, $user->refresh()->role);
        $this->assertSame(EmployerApplicationStatus::Pending, $application->refresh()->status);
    }

    public function test_it_approves_an_employer_application(): void
    {
        $admin = User::factory()->admin()->create();

        Notification::fake();

        $user = User::factory()->employee()->create();

        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $reviewedApplication = app(ReviewEmployerApplication::class)->execute(
            $admin,
            $application,
            EmployerApplicationStatus::Approved,
        );

        $user->refresh();

        $this->assertSame(
            EmployerApplicationStatus::Approved,
            $reviewedApplication->status,
        );

        $this->assertSame(UserRole::Employer, $user->role);
        $this->assertNotNull($reviewedApplication->reviewed_at);

        $this->assertDatabaseHas('employer_applications', [
            'id' => $application->id,
            'status' => EmployerApplicationStatus::Approved->value,
        ]);

        Notification::assertSentTo(
            $user,
            EmployerApplicationReviewed::class,
            function (EmployerApplicationReviewed $notification) use ($application, $user): bool {
                return $notification->applicationId === $application->id
                    && $notification->companyName === 'Acme Inc.'
                    && $notification->status === EmployerApplicationStatus::Approved
                    && $notification->rejectionReason === null
                    && $notification->via($user) === ['database', 'mail'];
            }
        );
    }

    public function test_it_rejects_an_employer_application_with_a_reason(): void
    {
        $admin = User::factory()->admin()->create();

        Notification::fake();

        $user = User::factory()->employee()->create();

        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $reviewedApplication = app(ReviewEmployerApplication::class)->execute(
            $admin,
            $application,
            EmployerApplicationStatus::Rejected,
            'Company information could not be verified.',
        );

        $this->assertSame(
            EmployerApplicationStatus::Rejected,
            $reviewedApplication->status,
        );

        $this->assertSame(
            'Company information could not be verified.',
            $reviewedApplication->rejection_reason,
        );

        $this->assertSame(UserRole::Employee, $user->fresh()->role);
        $this->assertNotNull($reviewedApplication->reviewed_at);

        Notification::assertSentTo(
            $user,
            EmployerApplicationReviewed::class,
            function (EmployerApplicationReviewed $notification) use ($application, $user): bool {
                return $notification->applicationId === $application->id
                    && $notification->companyName === 'Acme Inc.'
                    && $notification->status === EmployerApplicationStatus::Rejected
                    && $notification->rejectionReason === 'Company information could not be verified.'
                    && $notification->via($user) === ['database', 'mail'];
            }
        );
    }

    public function test_it_does_not_reject_an_application_without_a_reason(): void
    {
        $admin = User::factory()->admin()->create();

        $user = User::factory()->employee()->create();

        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->expectException(ValidationException::class);

        app(ReviewEmployerApplication::class)->execute(
            $admin,
            $application,
            EmployerApplicationStatus::Rejected,
        );
    }

    public function test_it_does_not_allow_reviewing_an_application_twice(): void
    {
        $admin = User::factory()->admin()->create();

        Notification::fake();

        $user = User::factory()->employee()->create();

        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $action = app(ReviewEmployerApplication::class);

        $action->execute($admin, $application, EmployerApplicationStatus::Approved);

        try {
            $action->execute(
                $admin,
                $application,
                EmployerApplicationStatus::Rejected,
                'Rejected.',
            );
        } catch (ValidationException) {
            Notification::assertSentToTimes(
                $user,
                EmployerApplicationReviewed::class,
                1,
            );

            return;
        }

        $this->fail('Expected a ValidationException was not thrown.');
    }

    public function test_it_does_not_allow_pending_as_a_review_result(): void
    {
        $admin = User::factory()->admin()->create();

        $user = User::factory()->employee()->create();

        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->expectException(ValidationException::class);

        app(ReviewEmployerApplication::class)->execute(
            $admin,
            $application,
            EmployerApplicationStatus::Pending,
        );
    }

    public function test_it_does_not_allow_cancelled_as_a_review_result(): void
    {
        $admin = User::factory()->admin()->create();
        Notification::fake();
        $user = User::factory()->employee()->create();
        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        try {
            app(ReviewEmployerApplication::class)->execute($admin, $application, EmployerApplicationStatus::Cancelled);
            $this->fail('Cancellation was accepted as an administrative decision.');
        } catch (ValidationException) {
            $this->assertSame(EmployerApplicationStatus::Pending, $application->fresh()->status);
            Notification::assertNothingSent();
        }
    }

    public function test_it_does_not_review_a_pending_application_after_user_becomes_employer(): void
    {
        $admin = User::factory()->admin()->create();
        Notification::fake();
        $user = User::factory()->employee()->create();
        $application = $user->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);
        $user->role = UserRole::Employer;
        $user->save();

        try {
            app(ReviewEmployerApplication::class)->execute($admin, $application, EmployerApplicationStatus::Approved);
            $this->fail('A stale pending application was approved.');
        } catch (ValidationException) {
            $this->assertSame(EmployerApplicationStatus::Pending, $application->fresh()->status);
            Notification::assertNothingSent();
        }
    }

    public function test_employee_cannot_review_an_employer_application(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs(User::factory()->admin()->create());

        $application = $employee->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->expectException(AuthorizationException::class);

        app(ReviewEmployerApplication::class)->execute(
            $employee,
            $application,
            EmployerApplicationStatus::Approved,
        );
    }

    public function test_employer_cannot_review_an_employer_application(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs(User::factory()->admin()->create());

        $application = $employer->employerApplications()->create([
            'company_name' => 'Acme Inc.',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->expectException(AuthorizationException::class);

        app(ReviewEmployerApplication::class)->execute(
            $employer,
            $application,
            EmployerApplicationStatus::Approved,
        );
    }

    public function test_review_rechecks_admin_rights_and_ignores_the_session(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->admin()->create());
        $user = User::factory()->employee()->create();
        $application = $user->employerApplications()->create([
            'company_name' => 'Acme', 'status' => EmployerApplicationStatus::Pending,
        ]);

        foreach ([['role' => UserRole::Employee], ['blocked_at' => now()], ['email_verified_at' => null]] as $changes) {
            $actor = User::factory()->admin()->create();
            $actor->fresh()->forceFill($changes)->save();
            try {
                app(ReviewEmployerApplication::class)->execute($actor, $application, EmployerApplicationStatus::Approved);
                $this->fail('Stale admin rights were accepted.');
            } catch (AuthorizationException) {
                $this->assertSame(EmployerApplicationStatus::Pending, $application->refresh()->status);
                $this->assertNull($application->reviewed_at);
                $this->assertTrue($user->refresh()->isEmployee());
            }
        }
        Notification::assertNothingSent();
    }

    public function test_approval_cannot_overwrite_a_new_admin_role(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $user = User::factory()->employee()->create();
        $application = $user->employerApplications()->create([
            'company_name' => 'Acme', 'status' => EmployerApplicationStatus::Pending,
        ]);
        $user->forceFill(['role' => UserRole::Admin])->save();

        try {
            app(ReviewEmployerApplication::class)->execute($admin, $application, EmployerApplicationStatus::Approved);
            $this->fail('An admin was converted to an employer.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('application', $exception->errors());
            $this->assertTrue($user->refresh()->isAdmin());
            $this->assertSame(EmployerApplicationStatus::Pending, $application->refresh()->status);
            Notification::assertNothingSent();
        }
    }
}
