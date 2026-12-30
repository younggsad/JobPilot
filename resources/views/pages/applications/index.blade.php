<?php

use App\Queries\JobApplicationsQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('My Applications')] class extends Component
{
    use WithPagination;

    private JobApplicationsQuery $query;

    public function boot(JobApplicationsQuery $query): void
    {
        $this->query = $query;
    }

    public function mount(): void
    {
        $this->authorize('viewAny', \App\Models\JobApplication::class);
    }

    #[Computed]
    public function applications(): LengthAwarePaginator
    {
        return $this->query->paginateOwn(auth()->user());
    }
}; ?>

<div class="w-full max-w-4xl space-y-6">
    <x-ui.page-heading title="My Applications" description="Track the jobs you have applied for." />

    @forelse ($this->applications as $application)
        <x-ui.panel wire:key="application-{{ $application->id }}" class="space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <flux:link :href="route('applications.show', $application)" wire:navigate class="font-medium">
                        {{ $application->job->title }}
                    </flux:link>
                    <flux:text class="mt-1">{{ $application->job->company->name }}</flux:text>
                </div>

                <x-ui.status-badge :status="$application->status" />
            </div>

            <flux:text class="text-sm">Submitted {{ $application->created_at->format('M d, Y') }}</flux:text>
        </x-ui.panel>
    @empty
        <x-ui.empty-state
            title="No applications yet"
            description="Explore careers to find a job and submit your first application."
            icon="briefcase"
        >
            <flux:button :href="route('careers.index')" variant="primary" wire:navigate>Browse careers</flux:button>
        </x-ui.empty-state>
    @endforelse

    {{ $this->applications->links() }}
</div>
