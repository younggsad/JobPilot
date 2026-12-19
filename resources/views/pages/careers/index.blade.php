<?php

use App\Enums\JobStatus;
use App\Models\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.guest'), Title('Careers')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function jobs(): LengthAwarePaginator
    {
        return Job::query()
            ->where('status', JobStatus::Published)
            ->with('company')
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);
    }
}; ?>

<div class="w-full space-y-6">
    <x-ui.page-heading title="Find your next job" description="Explore available job opportunities." />

    @if ($this->jobs->isEmpty())
        <x-ui.empty-state
            title="No jobs found"
            description="There are currently no published job listings."
            icon="briefcase"
        />
    @else
        <div class="space-y-4">
            @foreach ($this->jobs as $job)
                <x-ui.job-card :job="$job" :href="route('careers.show', $job)" wire:key="job-{{ $job->id }}" />
            @endforeach
        </div>

        {{ $this->jobs->links() }}
    @endif
</div>
