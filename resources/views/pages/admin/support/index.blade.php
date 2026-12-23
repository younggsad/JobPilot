<?php

use App\Models\SupportTicket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Support Requests')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function tickets(): LengthAwarePaginator
    {
        return SupportTicket::query()->with('user:id,name')->orderByRaw('CASE WHEN replied_at IS NULL THEN 0 ELSE 1 END')->latest()->paginate(20);
    }
}; ?>

<div class="w-full max-w-5xl space-y-6">
    <x-ui.page-heading title="Support Requests" description="Review messages from users." />
    <div class="space-y-3">
        @forelse ($this->tickets as $ticket)
            <a
                href="{{ route('admin.support.show', $ticket) }}"
                wire:navigate
                class="jp-panel jp-panel-hover block rounded-3xl p-5 text-inherit no-underline"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <flux:heading>{{ $ticket->subject }}</flux:heading>
                    <flux:badge :color="$ticket->replied_at ? 'green' : 'amber'">{{ $ticket->replied_at ? 'Answered' : 'Pending' }}</flux:badge>
                </div>
                <flux:text class="mt-2">{{ $ticket->user->name }} · {{ $ticket->created_at->format('M d, Y') }}</flux:text>
            </a>
        @empty
            <x-ui.empty-state
                title="No support requests"
                description="Messages from users will appear here."
                icon="lifebuoy"
            />
        @endforelse
        {{ $this->tickets->links() }}
    </div>
</div>
