<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class SupportTest extends TestCase
{
    use RefreshDatabase;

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
}
