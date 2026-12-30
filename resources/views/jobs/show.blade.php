@use('App\Enums\JobStatus')

<x-layouts::app title="Job Details">
    <div class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ui.back-link :href="route('jobs.index')">Back to jobs</x-ui.back-link>

            <div class="flex flex-wrap gap-2">
                @if ($job->status === JobStatus::Draft)
                    <form method="POST" action="{{ route('jobs.publish', $job) }}">
                        @csrf
                        @method('PATCH')
                        <flux:button type="submit" variant="primary" icon="check-circle">Publish</flux:button>
                    </form>
                @elseif ($job->status === JobStatus::Published)
                    <flux:modal.trigger name="close-job">
                        <flux:button variant="outline">Close job</flux:button>
                    </flux:modal.trigger>
                @endif

                <flux:modal.trigger name="delete-job">
                    <flux:button variant="danger" icon="trash">Delete</flux:button>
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
            <form method="POST" action="{{ route('jobs.destroy', $job) }}">
                @csrf
                @method('DELETE')
                <flux:button type="submit" variant="danger" icon="trash">Delete job</flux:button>
            </form>
        </x-modals.confirm-delete>

        @if ($job->status === JobStatus::Published)
            <x-modals.confirm-action
                name="close-job"
                title="Close job?"
                description="This job will no longer be visible in the public careers catalog."
                icon="x-mark"
                tone="warning"
            >
                <form method="POST" action="{{ route('jobs.close', $job) }}">
                    @csrf
                    @method('PATCH')
                    <flux:button type="submit" variant="outline" color="amber">Close job</flux:button>
                </form>
            </x-modals.confirm-action>
        @endif

        <x-jobs.details :job="$job" :show-status="true" />
    </div>
</x-layouts::app>
