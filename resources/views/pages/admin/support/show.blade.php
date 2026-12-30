<?php

use App\Models\SupportTicket;
use App\Services\Support\ReplyToSupportTicket;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Support Request')] class extends Component
{
    #[Locked]
    public SupportTicket $ticket;

    public string $reply = '';

    public function mount(SupportTicket $ticket): void
    {
        $this->ticket = $ticket->load('user');
    }

    public function answer(ReplyToSupportTicket $service): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $reply = $this->validate(['reply' => ['required', 'string', 'min:2', 'max:5000']])['reply'];

        $service->execute(auth()->user(), $this->ticket, $reply);
        $this->redirectRoute('admin.support.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <x-ui.back-link :href="route('admin.support.index')">Back to support requests</x-ui.back-link>
    <x-ui.page-heading :title="$ticket->subject" :description="'Request from '.$ticket->user->name" />
    <x-ui.panel><flux:text class="whitespace-pre-wrap">{{ $ticket->message }}</flux:text></x-ui.panel>
    @if ($ticket->replied_at)
        <x-ui.panel class="space-y-3">
            <flux:heading size="lg">Administration reply</flux:heading>
            <flux:text class="whitespace-pre-wrap">{{ $ticket->reply }}</flux:text>
        </x-ui.panel>
    @else
        <x-ui.panel class="space-y-4">
            <flux:heading size="lg">Reply</flux:heading>
            <form wire:submit="answer" class="space-y-4">
                <flux:textarea wire:model="reply" label="Reply to user" rows="5" maxlength="5000" required />
                <flux:button type="submit" variant="primary">Send reply</flux:button>
            </form>
        </x-ui.panel>
    @endif
</div>
