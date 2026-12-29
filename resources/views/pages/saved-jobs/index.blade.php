<?php

use App\Enums\JobStatus;
use App\Models\Job;
use App\Services\SavedJob\RemoveSavedJobService;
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
        $this->authorize('manageSavedJobs', Job::class);
    }

    #[Computed]
    public function jobs(): LengthAwarePaginator
    {
        return auth()->user()->savedJobs()
            ->available()
            ->with('company')
            ->orderByPivot('created_at', 'desc')
            ->orderByDesc('job_listings.id')
            ->paginate(10);
    }

    public function remove(int $jobId, RemoveSavedJobService $service): void
    {
        $this->authorize('manageSavedJobs', Job::class);

        $service->execute(auth()->user(), $jobId);
        unset($this->jobs);
    }
}; ?>

<div class="w-full max-w-4xl space-y-6">
    <x-ui.page-heading title="Saved Jobs" description="Jobs you want to revisit later." />

    @forelse ($this->jobs as $job)
        @if ($job->status === JobStatus::Published)
            <x-ui.job-card
                :job="$job"
                :href="route('careers.show', $job)"
                :show-status="true"
                wire:key="saved-job-{{ $job->id }}"
            >
                <x-slot:cardAction>
                    <flux:button wire:click="remove({{ $job->id }})" wire:loading.attr="disabled" variant="ghost">
                        Remove
                    </flux:button>
                </x-slot:cardAction>
            </x-ui.job-card>
        @else
            <x-ui.panel wire:key="saved-job-{{ $job->id }}" class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <flux:heading size="lg">{{ $job->title }}</flux:heading>
                        <flux:text>{{ $job->company->name }}</flux:text>
                    </div>

                    <x-ui.status-badge :status="$job->status" />
                </div>

                <flux:text>This job is no longer accepting applications.</flux:text>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-ui.job-meta :job="$job" />
                    <flux:button wire:click="remove({{ $job->id }})" wire:loading.attr="disabled" variant="ghost">
                        Remove
                    </flux:button>
                </div>
            </x-ui.panel>
        @endif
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
