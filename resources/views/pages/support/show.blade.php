<?php

use App\Models\SupportTicket;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Support Request')] class extends Component
{
    #[Locked]
    public SupportTicket $ticket;

    public function mount(SupportTicket $ticket): void
    {
        abort_unless($ticket->user_id === auth()->id(), 403);
        $this->ticket = $ticket;
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <x-ui.back-link :href="route('support.index')">Back to support</x-ui.back-link>
    <x-ui.page-heading :title="$ticket->subject" description="Support request" />
    <x-ui.panel class="space-y-4">
        <flux:badge :color="$ticket->replied_at ? 'green' : 'amber'">{{ $ticket->replied_at ? 'Answered' : 'Pending' }}</flux:badge>
        <flux:text class="whitespace-pre-wrap">{{ $ticket->message }}</flux:text>
    </x-ui.panel>
    @if ($ticket->reply)
        <x-ui.panel class="space-y-3">
            <flux:heading size="lg">Administration reply</flux:heading>
            <flux:text class="whitespace-pre-wrap">{{ $ticket->reply }}</flux:text>
        </x-ui.panel>
    @endif
</div>
