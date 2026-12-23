<?php

use App\Enums\JobStatus;
use App\Models\Job;
use Flux\Flux;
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

    public function publish(): void
    {
        $this->authorize('publish', $this->job);

        $this->job->update([
            'status' => JobStatus::Published,
        ]);
    }

    public function close(): void
    {
        $this->authorize('close', $this->job);

        $this->job->update([
            'status' => JobStatus::Closed,
        ]);

        Flux::modal('close-job')->close();
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->job);

        $this->job->delete();

        $this->redirectRoute('jobs.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.back-link :href="route('jobs.index')">Back to jobs</x-ui.back-link>

        <div class="flex flex-wrap gap-2">
            @if ($job->status === JobStatus::Draft)
                <flux:button variant="primary" icon="check-circle" wire:click="publish"> Publish </flux:button>
            @endif

            @if ($job->status === JobStatus::Published)
                <flux:modal.trigger name="close-job">
                    <flux:button variant="outline"> Close job </flux:button>
                </flux:modal.trigger>
            @endif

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
        description="This will permanently delete the job listing. This action cannot be undone."
        icon="trash"
    >
        <flux:button variant="danger" icon="trash" wire:click="delete"> Delete job </flux:button>
    </x-modals.confirm-delete>

    <x-modals.confirm-action
        name="close-job"
        title="Close job?"
        description="This job will no longer be visible in the public careers catalog."
        icon="x-mark"
        tone="warning"
    >
        <flux:button variant="outline" color="amber" wire:click="close"> Close job </flux:button>
    </x-modals.confirm-action>

    <x-jobs.details :job="$job" :show-status="true" />
</div>
