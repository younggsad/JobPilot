<?php

namespace Tests\Feature\Notifications;

use App\Enums\EmployerApplicationStatus;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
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
            ->call('openApplication', $notification->id)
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
            ->call('openApplication', $other->id)
            ->assertNotFound();

        $this->assertNull($other->fresh()->read_at);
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
            'open application' => ['openApplication', ['unknown-id']],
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
}
