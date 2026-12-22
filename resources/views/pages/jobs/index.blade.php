<?php

use App\Models\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Jobs')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function jobs(): LengthAwarePaginator
    {
        return Job::query()
            ->available()
            ->whereHas('company', function ($query) {
                $query->where('user_id', auth()->id());
            })
            ->with('company')
            ->latest()
            ->paginate(20);
    }
}; ?>

<div class="w-full space-y-6">
    <x-ui.page-heading title="Jobs" description="Manage your job listings.">
        <x-slot:actions>
            <flux:button :href="route('jobs.create')" variant="primary" icon="plus" wire:navigate
                >Create job</flux:button>
        </x-slot:actions>
    </x-ui.page-heading>

    @if ($this->jobs->isEmpty())
        <x-ui.empty-state title="No jobs yet" description="Create your first job listing." icon="briefcase">
            <flux:button :href="route('jobs.create')" variant="primary" wire:navigate>Create job</flux:button>
        </x-ui.empty-state>
    @else
        <div class="space-y-4">
            @foreach ($this->jobs as $job)
                <x-ui.job-card
                    :job="$job"
                    :href="route('jobs.show', $job)"
                    :show-status="true"
                    wire:key="job-{{ $job->id }}"
                />
            @endforeach
        </div>

        {{ $this->jobs->links() }}
    @endif
</div>
