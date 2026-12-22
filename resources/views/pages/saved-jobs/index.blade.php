<?php

use App\Enums\JobStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Saved Jobs')] class extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isEmployee() && auth()->user()->hasVerifiedEmail(), 403);
    }

    #[Computed]
    public function jobs(): LengthAwarePaginator
    {
        return auth()->user()->savedJobs()
            ->with('company')
            ->orderByPivot('created_at', 'desc')
            ->orderByDesc('job_listings.id')
            ->paginate(10);
    }

    public function remove(int $jobId): void
    {
        abort_unless(auth()->user()?->isEmployee() && auth()->user()->hasVerifiedEmail(), 403);

        auth()->user()->savedJobs()->detach($jobId);
        unset($this->jobs);
    }
}; ?>

<div class="w-full max-w-4xl space-y-6">
    <x-ui.page-heading title="Saved Jobs" description="Jobs you want to revisit later." />

    @forelse ($this->jobs as $job)
        <x-ui.panel wire:key="saved-job-{{ $job->id }}" class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 space-y-1">
                    @if ($job->status === JobStatus::Published)
                        <flux:link :href="route('careers.show', $job)" wire:navigate class="font-medium">
                            {{ $job->title }}
                        </flux:link>
                    @else
                        <flux:heading size="lg">{{ $job->title }}</flux:heading>
                    @endif
                    <flux:text>{{ $job->company->name }}</flux:text>
                </div>

                <x-ui.status-badge :status="$job->status" />
            </div>

            @if ($job->status !== JobStatus::Published)
                <flux:text>This job is no longer accepting applications.</flux:text>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <x-ui.job-meta :job="$job" />
                <flux:button wire:click="remove({{ $job->id }})" wire:loading.attr="disabled" variant="ghost">
                    Remove
                </flux:button>
            </div>
        </x-ui.panel>
    @empty
        <x-ui.empty-state
            title="No saved jobs yet"
            description="Browse careers and save jobs you want to revisit."
            icon="bookmark"
        >
            <flux:button :href="route('careers.index')" variant="primary" wire:navigate>Browse careers</flux:button>
        </x-ui.empty-state>
    @endforelse

    {{ $this->jobs->links() }}
</div>
