<?php

namespace Tests\Feature\Notifications;

use App\Enums\EmployerApplicationStatus;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
use App\Notifications\JobApplicationStatusChanged;
use App\Notifications\JobApplicationSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotificationDropdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_mark_one_and_all_own_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $first = $this->createNotification($user);
        $second = $this->createNotification($user);
        $otherUser = User::factory()->create();
        $other = $this->createNotification($otherUser);

        Livewire::actingAs($user)
            ->test('notifications.notification-dropdown')
            ->call('markAsRead', $first->id)
            ->assertHasNoErrors()
            ->call('markAllAsRead')
            ->assertHasNoErrors();

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNull($other->fresh()->read_at);
    }

    public function test_user_can_clear_only_own_notifications(): void
    {
        $user = User::factory()->create();
        $own = $this->createNotification($user);
        $otherUser = User::factory()->create();
        $other = $this->createNotification($otherUser);

        Livewire::actingAs($user)
            ->test('notifications.notification-dropdown')
            ->call('deleteAll')
            ->assertDispatched('modal-close');

        $this->assertDatabaseMissing('notifications', ['id' => $own->id]);
        $this->assertDatabaseHas('notifications', ['id' => $other->id]);
    }

    public function test_user_can_open_own_application_from_notification(): void
    {
        $user = User::factory()->create();
        $application = $user->employerApplications()->create([
            'company_name' => 'Acme',
            'status' => EmployerApplicationStatus::Pending,
        ]);
        $notification = $this->createNotification($user, $application->id);

        Livewire::actingAs($user)
            ->test('notifications.notification-dropdown')
            ->call('openNotification', $notification->id)
            ->assertRedirect(route('employer-applications.show', $application));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_open_or_mark_another_users_notification(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $other = $this->createNotification($otherUser);

        Livewire::actingAs($user)
            ->test('notifications.notification-dropdown')
            ->call('markAsRead', $other->id)
            ->assertNotFound();

        Livewire::actingAs($user)
            ->test('notifications.notification-dropdown')
            ->call('openNotification', $other->id)
            ->assertNotFound();

        $this->assertNull($other->fresh()->read_at);
    }

    public function test_job_application_notifications_open_only_the_recipient_record(): void
    {
        $employer = User::factory()->employer()->create();
        $employee = User::factory()->employee()->create();
        $otherEmployer = User::factory()->employer()->create();
        $job = $employer->companies()->create(['name' => 'Acme'])->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => 'published',
        ]);
        $application = $employee->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $incoming = $this->createJobNotification($employer, JobApplicationSubmitted::class, $application->id);
        $status = $this->createJobNotification($employee, JobApplicationStatusChanged::class, $application->id);
        $forged = $this->createJobNotification($otherEmployer, JobApplicationSubmitted::class, $application->id);

        Livewire::actingAs($employer)->test('notifications.notification-dropdown')
            ->call('openNotification', $incoming->id)
            ->assertRedirect(route('incoming-applications.show', $application));
        Livewire::actingAs($employee)->test('notifications.notification-dropdown')
            ->call('openNotification', $status->id)
            ->assertRedirect(route('applications.show', $application));
        Livewire::actingAs($otherEmployer)->test('notifications.notification-dropdown')
            ->call('openNotification', $forged->id)
            ->assertNotFound();

        $this->assertNotNull($incoming->fresh()->read_at);
        $this->assertNotNull($status->fresh()->read_at);
        $this->assertNull($forged->fresh()->read_at);
    }

    public function test_hidden_and_deleted_applications_leave_notifications_unread_without_redirecting(): void
    {
        $employer = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create();
        $company = $employer->companies()->create(['name' => 'Acme']);
        $job = $company->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => 'published',
        ]);
        $application = $candidate->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $incoming = $this->createJobNotification($employer, JobApplicationSubmitted::class, $application->id);
        $status = $this->createJobNotification($candidate, JobApplicationStatusChanged::class, $application->id);
        $company->forceFill(['blocked_at' => now()])->save();

        Livewire::actingAs($candidate)->test('notifications.notification-dropdown')
            ->call('openNotification', $status->id)
            ->assertNoRedirect()->assertDispatched('modal-show', name: 'application-unavailable');
        $this->assertNull($status->fresh()->read_at);

        $job->delete();
        Livewire::actingAs($employer)->test('notifications.notification-dropdown')
            ->call('openNotification', $incoming->id)
            ->assertNoRedirect()->assertDispatched('modal-show', name: 'application-unavailable');
        $this->assertNull($incoming->fresh()->read_at);
    }

    #[DataProvider('notificationActions')]
    public function test_guest_cannot_run_notification_actions(string $action, array $parameters): void
    {
        Livewire::test('notifications.notification-dropdown')
            ->call($action, ...$parameters)
            ->assertForbidden();
    }

    public static function notificationActions(): array
    {
        return [
            'mark one' => ['markAsRead', ['unknown-id']],
            'open application' => ['openNotification', ['unknown-id']],
            'mark all' => ['markAllAsRead', []],
            'clear all' => ['deleteAll', []],
        ];
    }

    private function createNotification(User $user, ?int $applicationId = null): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => EmployerApplicationReceived::class,
            'data' => [
                'application_id' => $applicationId,
                'company_name' => 'Acme',
                'message' => 'Application received.',
            ],
        ]);
    }

    private function createJobNotification(User $user, string $type, int $applicationId): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => $type,
            'data' => [
                'application_id' => $applicationId,
                'job_title' => 'Developer',
                'message' => 'Application update.',
            ],
        ]);
    }
}
