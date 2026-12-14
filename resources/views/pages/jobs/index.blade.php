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
            ->whereHas('company', function ($query) {
                $query->where('user_id', auth()->id());
            })
            ->with('company')
            ->latest()
            ->paginate(20);
    }
}; ?>

<div class="w-full space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">Jobs</flux:heading>
            <flux:text class="mt-1"> Manage your job listings. </flux:text>
        </div>

        <flux:button :href="route('jobs.create')" variant="primary" wire:navigate> Create job </flux:button>
    </div>

    @if ($this->jobs->isEmpty())
        <div class="rounded-xl border border-dashed p-8 text-center">
            <flux:heading size="lg">No jobs yet</flux:heading>

            <flux:text class="mt-2"> Create your first job listing. </flux:text>

            <flux:button :href="route('jobs.create')" variant="primary" class="mt-4" wire:navigate>
                Create job
            </flux:button>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($this->jobs as $job)
                <div class="space-y-3 rounded-xl border p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <flux:heading size="lg"> {{ $job->title }} </flux:heading>

                            <flux:text class="mt-1"> {{ $job->company->name }} </flux:text>
                        </div>

                        <flux:badge> {{ str($job->status->value)->replace('_', ' ')->title() }} </flux:badge>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <flux:badge color="blue">
                            {{ str($job->employment_type->value)->replace('_', ' ')->title() }}
                        </flux:badge>

                        <flux:badge color="green">
                            {{ str($job->workplace_type->value)->replace('_', ' ')->title() }}
                        </flux:badge>

                        @if ($job->location)
                            <flux:badge> {{ $job->location }} </flux:badge>
                        @endif
                    </div>

                    <div class="flex justify-end">
                        <flux:button :href="route('jobs.show', $job)" variant="ghost" wire:navigate>
                            View details
                        </flux:button>
                    </div>
                </div>
            @endforeach
        </div>

        {{ $this->jobs->links() }}
    @endif
</div>
