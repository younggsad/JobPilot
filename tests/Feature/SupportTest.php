<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketUpdated;
use App\Services\Support\CreateSupportTicket;
use App\Services\Support\ReplyToSupportTicket;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class SupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_replaying_the_same_support_form_does_not_duplicate_the_ticket_or_notifications(): void
    {
        $employee = User::factory()->employee()->create();
        User::factory()->admin()->create();
        $form = Livewire::actingAs($employee)->test('pages::support.index')
            ->set('subject', 'Account question')
            ->set('message', 'Please help with my account.')
            ->call('submit');
        $ticket = SupportTicket::query()->sole();

        $form->call('submit')->assertRedirect(route('support.show', $ticket));
        $form->set('subject', 'Changed subject')->call('submit')->assertHasErrors('subject');
        $this->assertDatabaseCount('support_tickets', 1);
        $this->assertDatabaseCount('notifications', 1);

        Livewire::actingAs($employee)->test('pages::support.index')
            ->set('subject', 'Account question')
            ->set('message', 'Please help with my account.')
            ->call('submit')->assertHasNoErrors();
        $this->assertDatabaseCount('support_tickets', 2);
    }

    public function test_client_cannot_replace_the_support_form_request_id(): void
    {
        $form = Livewire::actingAs(User::factory()->employee()->create())->test('pages::support.index');

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $form->set('requestId', (string) Str::uuid());
    }

    public function test_support_request_ids_are_scoped_to_the_author(): void
    {
        $id = (string) Str::uuid();
        $create = app(CreateSupportTicket::class);
        foreach (User::factory()->employee()->count(2)->create() as $user) {
            $ticket = $create->execute($user, 'Account question', 'Please help with my account.', $id);
            $this->assertSame($user->id, $ticket->user_id);
        }
        $this->assertDatabaseCount('support_tickets', 2);
    }

    public function test_notification_failure_rolls_back_submission_and_allows_clean_retry(): void
    {
        config(['queue.default' => 'database']);
        $employee = User::factory()->employee()->create();
        User::factory()->admin()->count(2)->create();
        $requestId = (string) Str::uuid();
        $submit = fn () => app(CreateSupportTicket::class)->execute($employee, 'Account question', 'Please help with my account.', $requestId);
        $sent = 0;
        Event::listen(NotificationSent::class, function (NotificationSent $event) use (&$sent): void {
            if ($event->notification instanceof SupportTicketUpdated && ++$sent === 2) {
                throw new RuntimeException('Notification failed');
            }
        });

        try {
            $submit();
            $this->fail('Notification failure was expected');
        } catch (RuntimeException $exception) {
            $this->assertSame('Notification failed', $exception->getMessage());
        }

        $this->assertDatabaseCount('support_tickets', 0);
        $this->assertDatabaseCount('notifications', 0);

        $submit();

        $this->assertDatabaseCount('support_tickets', 1);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_support_request_reply_and_access(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $employer = User::factory()->employer()->create();

        Livewire::actingAs($employee)->test('pages::support.index')
            ->set('subject', 'Account question')
            ->set('message', 'Please help me with my account.')
            ->call('submit')->assertHasNoErrors();

        $ticket = SupportTicket::query()->firstOrFail();
        Notification::assertSentTo($admin, SupportTicketUpdated::class);
        $this->actingAs($employer)->get(route('support.show', $ticket))->assertForbidden();
        $this->get(route('admin.support.show', $ticket))->assertForbidden();
        Livewire::actingAs($employer)->test('pages::support.index')
            ->set('subject', 'Company question')
            ->set('message', 'Please help me with my company.')
            ->call('submit')->assertHasNoErrors();
        $this->assertDatabaseCount('support_tickets', 2);

        Livewire::actingAs($admin)->test('pages::admin.support.show', ['ticket' => $ticket])
            ->set('reply', 'We have reviewed your account.')
            ->call('answer')->assertHasNoErrors();

        $this->assertSame('We have reviewed your account.', $ticket->fresh()->reply);
        Notification::assertSentTo($employee, SupportTicketUpdated::class);
        $this->actingAs($employee)->get(route('support.show', $ticket))
            ->assertOk()->assertSee('We have reviewed your account.');

        Livewire::actingAs($admin)->test('pages::admin.support.show', ['ticket' => $ticket])
            ->set('reply', 'Second answer')
            ->call('answer')->assertHasErrors(['reply']);
    }

    public function test_only_admins_receive_requests_and_only_the_author_receives_the_first_reply(): void
    {
        Notification::fake();
        $admins = User::factory()->admin()->count(2)->create();
        $owner = User::factory()->employer()->create();
        User::factory()->employee()->create();

        $ticket = app(CreateSupportTicket::class)->execute($owner, 'Company question', 'Please help with my company.', (string) Str::uuid());
        foreach ($admins as $admin) {
            Notification::assertSentTo($admin, SupportTicketUpdated::class,
                fn (SupportTicketUpdated $notice) => $notice->ticketId === $ticket->id
                    && $notice->subject === $ticket->subject && ! $notice->answered);
        }
        Notification::assertCount(2);

        $secondTab = Livewire::actingAs($admins[1])->test('pages::admin.support.show', ['ticket' => $ticket])
            ->set('reply', 'Late reply');
        app(ReplyToSupportTicket::class)->execute($admins[0], $ticket, 'First reply');
        $secondTab->call('answer')->assertHasErrors(['reply']);

        $this->assertSame('First reply', $ticket->refresh()->reply);
        $this->assertSame($admins[0]->id, $ticket->replied_by);
        $this->assertNotNull($ticket->replied_at);
        Notification::assertSentTo($owner, SupportTicketUpdated::class,
            fn (SupportTicketUpdated $notice) => $notice->ticketId === $ticket->id && $notice->answered);
        Notification::assertCount(3);
    }

    public function test_services_recheck_access_for_stale_actors(): void
    {
        Notification::fake();
        $owner = User::factory()->employee()->create();
        $admin = User::factory()->admin()->create();
        $create = app(CreateSupportTicket::class);
        $ticket = $create->execute($owner, 'Account question', 'Please help with my account.', (string) Str::uuid());
        $owner->fresh()->forceFill(['blocked_at' => now()])->save();
        $admin->fresh()->forceFill(['email_verified_at' => null])->save();

        foreach ([$owner, User::factory()->admin()->create(), User::factory()->employer()->unverified()->create()] as $actor) {
            try {
                $create->execute($actor, 'Invalid request', 'This should be forbidden.', (string) Str::uuid());
                $this->fail('Forbidden request accepted.');
            } catch (AuthorizationException) {
                $this->assertDatabaseCount('support_tickets', 1);
            }
        }

        foreach ([$admin, User::factory()->employer()->create()] as $actor) {
            try {
                app(ReplyToSupportTicket::class)->execute($actor, $ticket, 'Invalid reply');
                $this->fail('Forbidden reply accepted.');
            } catch (AuthorizationException) {
                $this->assertNull($ticket->refresh()->replied_at);
            }
        }
        Notification::assertCount(1);
    }

    public function test_support_notifications_are_written_in_the_ticket_transaction(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->employee()->create();
        DB::beginTransaction();
        try {
            $ticket = app(CreateSupportTicket::class)->execute($owner, 'Account question', 'Please help with my account.', (string) Str::uuid());
            app(ReplyToSupportTicket::class)->execute($admin, $ticket, 'First reply');
            $this->assertDatabaseCount('notifications', 2);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('support_tickets', 0);
        $this->assertDatabaseCount('notifications', 0);
        $ticket = app(CreateSupportTicket::class)->execute($owner, 'Account question', 'Please help with my account.', (string) Str::uuid());
        $this->assertSame(1, $admin->notifications()->count());
        app(ReplyToSupportTicket::class)->execute($admin, $ticket, 'Committed reply');
        $this->assertSame(1, $owner->notifications()->count());
        $this->assertDatabaseCount('notifications', 2);
    }
}
