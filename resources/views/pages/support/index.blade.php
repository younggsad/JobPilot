<?php

use App\Models\SupportTicket;
use App\Services\Support\CreateSupportTicket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Support')] class extends Component
{
    use WithPagination;

    #[Locked]
    public string $requestId;

    public string $subject = '';

    public string $message = '';

    public function mount(): void
    {
        $this->requestId = (string) Str::uuid();
    }

    #[Computed]
    public function tickets(): LengthAwarePaginator
    {
        return SupportTicket::query()->where('user_id', auth()->id())->latest()->paginate(10);
    }

    public function submit(CreateSupportTicket $service): void
    {
        abort_if(auth()->user()->isAdmin(), 403);
        $data = $this->validate([
            'subject' => ['required', 'string', 'min:3', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $ticket = $service->execute(auth()->user(), $data['subject'], $data['message'], $this->requestId);
        $this->redirectRoute('support.show', ['ticket' => $ticket], navigate: true);
    }
}; ?>

<div class="w-full max-w-4xl space-y-6">
    <x-ui.page-heading title="Support" description="Contact the JobPilot administration team." />
    @unless (auth()->user()->isAdmin())
        <x-ui.panel class="space-y-4">
            <flux:heading size="lg">New request</flux:heading>
            <form wire:submit="submit" class="space-y-4">
                <flux:input wire:model="subject" label="Subject" maxlength="255" required />
                <flux:textarea wire:model="message" label="Message" rows="5" maxlength="5000" required />
                <flux:button type="submit" variant="primary">Send request</flux:button>
            </form>
        </x-ui.panel>
    @endunless
    <div class="space-y-3">
        <flux:heading size="lg">Your requests</flux:heading>
        @forelse ($this->tickets as $ticket)
            <a
                href="{{ route('support.show', $ticket) }}"
                wire:navigate
                class="jp-panel jp-panel-hover block rounded-3xl p-5 text-inherit no-underline"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <flux:heading>{{ $ticket->subject }}</flux:heading>
                    <flux:badge :color="$ticket->replied_at ? 'green' : 'amber'">{{ $ticket->replied_at ? 'Answered' : 'Pending' }}</flux:badge>
                </div>
                <flux:text class="mt-2">{{ $ticket->created_at->format('M d, Y') }}</flux:text>
            </a>
        @empty
            <x-ui.empty-state
                title="No requests yet"
                description="Your support requests will appear here."
                icon="lifebuoy"
            />
        @endforelse
        {{ $this->tickets->links() }}
    </div>
</div>
