<?php

use App\Models\JobApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Incoming Applications')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function applications(): LengthAwarePaginator
    {
        return JobApplication::query()
            ->visible()
            ->whereHas('job.company', fn ($query) => $query->where('user_id', auth()->id()))
            ->with(['job.company', 'user'])
            ->latest()
            ->paginate(10);
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-6">
    <x-ui.page-heading title="Incoming Applications" description="Review applications for your jobs." />

    @forelse ($this->applications as $application)
        <a
            href="{{ route('incoming-applications.show', $application) }}"
            wire:navigate
            wire:key="application-{{ $application->id }}"
            class="jp-panel jp-panel-hover block rounded-3xl p-6 sm:p-7"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="font-medium">{{ $application->user->name }}</span>
                    <flux:text>{{ $application->job->title }}</flux:text>
                    <flux:text class="text-sm">{{ $application->job->company->name }}</flux:text>
                </div>

                <x-ui.status-badge :status="$application->status" />
            </div>
        </a>
    @empty
        <x-ui.empty-state
            title="No applications yet"
            description="Applications for your jobs will appear here."
            icon="briefcase"
        />
    @endforelse

    {{ $this->applications->links() }}
</div>
