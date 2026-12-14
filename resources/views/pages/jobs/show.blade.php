<?php

use App\Models\Job;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Job Details')] class extends Component
{
    #[Locked]
    public Job $job;

    public function mount(Job $job): void
    {
        $this->job = $job;

        $this->authorize('view', $this->job);

        $this->job->load('company');
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->job);

        $this->job->delete();

        $this->redirectRoute('jobs.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <flux:button :href="route('jobs.index')" variant="ghost" wire:navigate> Back to jobs </flux:button>

        <div class="flex gap-2">
            <flux:modal.trigger name="delete-job">
                <flux:button variant="danger" icon="trash"> Delete </flux:button>
            </flux:modal.trigger>

            <flux:button :href="route('jobs.edit', $job)" variant="primary" wire:navigate icon="pencil">
                Edit job
            </flux:button>
        </div>
    </div>

    <x-modals.confirm-delete
        name="delete-job"
        title="Delete job?"
        description="Are you sure you want to delete this job? This action cannot be undone."
    >
        <flux:button variant="danger" icon="trash" wire:click="delete"> Delete job </flux:button>
    </x-modals.confirm-delete>

    <div class="space-y-4">
        <div>
            <flux:heading size="xl"> {{ $job->title }} </flux:heading>

            <flux:text class="mt-1"> {{ $job->company->name }} </flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:badge> {{ str($job->status->value)->replace('_', ' ')->title() }} </flux:badge>

            <flux:badge color="blue"> {{ str($job->employment_type->value)->replace('_', ' ')->title() }} </flux:badge>

            <flux:badge color="green"> {{ str($job->workplace_type->value)->replace('_', ' ')->title() }} </flux:badge>
        </div>

        <flux:separator />

        <div>
            <flux:heading size="sm">Description</flux:heading>

            <div class="mt-2 whitespace-pre-line">{{ $job->description }}</div>
        </div>

        @if ($job->location)
            <div>
                <flux:heading size="sm">Location</flux:heading>
                <flux:text class="mt-1">{{ $job->location }}</flux:text>
            </div>
        @endif

        @if ($job->salary_min !== null || $job->salary_max !== null)
            <div>
                <flux:heading size="sm">Salary</flux:heading>

                <flux:text class="mt-1">
                    @if ($job->salary_min !== null && $job->salary_max !== null)
                        {{ number_format((float) $job->salary_min, 2, '.', ',') }}
                        –
                        {{ number_format((float) $job->salary_max, 2, '.', ',') }}
                    @elseif ($job->salary_min !== null)
                        From {{ number_format((float) $job->salary_min, 2, '.', ',') }}
                    @else
                        Up to {{ number_format((float) $job->salary_max, 2, '.', ',') }}
                    @endif

                    {{ $job->currency }}
                </flux:text>
            </div>
        @endif

        <flux:separator />

        <flux:text> Created {{ $job->created_at->format('M d, Y') }} </flux:text>
    </div>
</div>
