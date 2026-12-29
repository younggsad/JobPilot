<x-layouts::app title="Jobs">
    <div class="w-full space-y-6">
        <x-ui.page-heading title="Jobs" description="Manage your job listings.">
            <x-slot:actions>
                <flux:button :href="route('jobs.create')" variant="primary" icon="plus" wire:navigate>
                    Create job
                </flux:button>
            </x-slot:actions>
        </x-ui.page-heading>

        @if ($jobs->isEmpty())
            <x-ui.empty-state title="No jobs yet" description="Create your first job listing." icon="briefcase">
                <flux:button :href="route('jobs.create')" variant="primary" wire:navigate>Create job</flux:button>
            </x-ui.empty-state>
        @else
            <div class="space-y-4">
                @foreach ($jobs as $job)
                    <x-ui.job-card :job="$job" :href="route('jobs.show', $job)" :show-status="true" />
                @endforeach
            </div>

            {{ $jobs->links() }}
        @endif
    </div>
</x-layouts::app>
