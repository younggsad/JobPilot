<?php

namespace Tests\Feature\Notifications;

use App\Enums\EmployerApplicationStatus;
use App\Enums\UserRole;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
use App\Notifications\EmployerApplicationReviewed;
use App\Notifications\JobApplicationStatusChanged;
use App\Notifications\JobApplicationSubmitted;
use App\Notifications\JobRemovedByModerator;
use App\Notifications\JobReportReviewed;
use App\Notifications\SupportTicketUpdated;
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

        $company->forceFill(['blocked_at' => null])->save();
        Livewire::actingAs($candidate)->test('notifications.notification-dropdown')
            ->call('openNotification', $status->id)->assertRedirect(route('applications.show', $application));
        $readAt = $status->refresh()->read_at;
        $this->assertNotNull($readAt);

        $job->delete();
        Livewire::actingAs($candidate)->test('notifications.notification-dropdown')
            ->call('openNotification', $status->id)->assertNoRedirect()->assertDispatched('modal-show');
        $this->assertEquals($readAt, $status->refresh()->read_at);

        Livewire::actingAs($employer)->test('notifications.notification-dropdown')
            ->call('openNotification', $incoming->id)
            ->assertNoRedirect()->assertDispatched('modal-show', name: 'application-unavailable');
        $this->assertNull($incoming->fresh()->read_at);
    }

    public function test_role_change_makes_an_old_status_link_unavailable_without_reading_it(): void
    {
        $candidate = User::factory()->employee()->create();
        $job = User::factory()->employer()->create()->companies()->create(['name' => 'Acme'])->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => 'published',
        ]);
        $application = $candidate->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $notice = $this->createJobNotification($candidate, JobApplicationStatusChanged::class, $application->id);
        $candidate->fresh()->forceFill(['role' => UserRole::Employer])->save();

        Livewire::actingAs($candidate)->test('notifications.notification-dropdown')
            ->call('openNotification', $notice->id)
            ->assertNoRedirect()->assertDispatched('modal-show', name: 'application-unavailable');

        $this->assertNull($notice->refresh()->read_at);
    }

    public function test_support_targets_follow_access_and_deleted_tickets_remain_unread(): void
    {
        $owner = User::factory()->employee()->create();
        $admin = User::factory()->admin()->create();
        $other = User::factory()->employee()->create();
        $ticket = SupportTicket::query()->create(['user_id' => $owner->id, 'subject' => 'Account', 'message' => 'Please help.']);

        foreach (['support.show' => $owner, 'admin.support.show' => $admin] as $route => $recipient) {
            $notice = $this->notice($recipient, SupportTicketUpdated::class, ['ticket_id' => $ticket->id]);
            Livewire::actingAs($recipient)->test('notifications.notification-dropdown')
                ->call('openNotification', $notice->id)->assertRedirect(route($route, $ticket));
            $this->assertNotNull($notice->refresh()->read_at);
        }

        $foreign = $this->notice($other, SupportTicketUpdated::class, ['ticket_id' => $ticket->id]);
        Livewire::actingAs($other)->test('notifications.notification-dropdown')
            ->call('openNotification', $foreign->id)->assertForbidden();
        $this->assertNull($foreign->refresh()->read_at);

        $deleted = $this->notice($owner, SupportTicketUpdated::class, ['ticket_id' => $ticket->id]);
        $ticket->delete();
        Livewire::actingAs($owner)->test('notifications.notification-dropdown')
            ->call('openNotification', $deleted->id)->assertNoRedirect()->assertDispatched('modal-show');
        $this->assertNull($deleted->refresh()->read_at);
    }

    public function test_reviewed_request_must_belong_to_recipient_and_exist(): void
    {
        $owner = User::factory()->employer()->create();
        $other = User::factory()->employee()->create();
        $request = $owner->employerApplications()->create(['company_name' => 'Acme', 'status' => EmployerApplicationStatus::Approved]);
        $data = ['application_id' => $request->id];
        $notice = $this->notice($owner, EmployerApplicationReviewed::class, $data);
        $foreign = $this->notice($other, EmployerApplicationReviewed::class, $data);

        Livewire::actingAs($other)->test('notifications.notification-dropdown')
            ->call('openNotification', $foreign->id)->assertNotFound();
        $this->assertNull($foreign->refresh()->read_at);
        Livewire::actingAs($owner)->test('notifications.notification-dropdown')
            ->call('openNotification', $notice->id)->assertRedirect(route('employer-applications.show', $request));
        $this->assertNotNull($notice->refresh()->read_at);

        $deleted = $this->createNotification($owner, $request->id);
        $request->delete();
        Livewire::actingAs($owner)->test('notifications.notification-dropdown')
            ->call('openNotification', $deleted->id)->assertNoRedirect()->assertDispatched('modal-show');
        $this->assertNull($deleted->refresh()->read_at);
    }

    public function test_unknown_types_and_malformed_targets_never_open_an_employer_request(): void
    {
        $user = User::factory()->employee()->create();
        $request = $user->employerApplications()->create(['company_name' => 'Acme', 'status' => EmployerApplicationStatus::Pending]);

        foreach ([
            ['unknown', ['application_id' => $request->id]],
            [EmployerApplicationReceived::class, []],
            [EmployerApplicationReviewed::class, ['application_id' => [$request->id]]],
            [JobApplicationSubmitted::class, ['application_id' => -1]],
            [SupportTicketUpdated::class, ['ticket_id' => 'bad']],
        ] as [$type, $data]) {
            $notice = $this->notice($user, $type, $data);
            Livewire::actingAs($user)->test('notifications.notification-dropdown')
                ->call('openNotification', $notice->id)->assertNotFound();
            $this->assertNull($notice->refresh()->read_at);
        }
    }

    public function test_unverified_recipient_cannot_open_an_application_or_mark_it_read_by_opening(): void
    {
        $user = User::factory()->employee()->unverified()->create();
        $request = $user->employerApplications()->create(['company_name' => 'Acme', 'status' => EmployerApplicationStatus::Pending]);
        $notice = $this->createNotification($user, $request->id);
        Livewire::actingAs($user)->test('notifications.notification-dropdown')
            ->call('openNotification', $notice->id)->assertNoRedirect()->assertDispatched('modal-show');
        $this->assertNull($notice->refresh()->read_at);
    }

    public function test_malformed_notification_ids_are_rejected_before_lookup(): void
    {
        $user = User::factory()->employee()->create();
        foreach (['openNotification', 'markAsRead'] as $action) {
            Livewire::actingAs($user)->test('notifications.notification-dropdown')
                ->call($action, 'not-a-uuid')->assertNotFound();
        }
    }

    public function test_moderation_notices_are_read_once_without_navigation(): void
    {
        $user = User::factory()->employee()->create();
        foreach ([JobRemovedByModerator::class, JobReportReviewed::class] as $type) {
            $notice = $this->notice($user, $type, []);
            $dropdown = Livewire::actingAs($user)->test('notifications.notification-dropdown');
            $dropdown->call('openNotification', $notice->id)->assertNoRedirect()->assertNotDispatched('modal-show');
            $readAt = $notice->refresh()->read_at;
            $this->assertNotNull($readAt);
            $this->travel(1)->minute();
            $dropdown->call('openNotification', $notice->id)->assertNoRedirect();
            $this->assertEquals($readAt, $notice->refresh()->read_at);
        }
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

    private function notice(User $recipient, string $type, array $data): DatabaseNotification
    {
        return $recipient->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => $type, 'data' => $data,
        ]);
    }

    private function createNotification(User $user, ?int $applicationId = null): DatabaseNotification
    {
        return $this->notice($user, EmployerApplicationReceived::class, [
            'application_id' => $applicationId,
            'company_name' => 'Acme',
            'message' => 'Application received.',
        ]);
    }

    private function createJobNotification(User $user, string $type, int $applicationId): DatabaseNotification
    {
        return $this->notice($user, $type, [
            'application_id' => $applicationId,
            'job_title' => 'Developer',
            'message' => 'Application update.',
        ]);
    }
}
