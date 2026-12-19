@props(['job', 'href', 'showStatus' => false])

<x-ui.panel {{ $attributes->class('space-y-4') }}>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <flux:heading size="lg">
                <flux:link :href="$href" wire:navigate variant="ghost">{{ $job->title }}</flux:link>
            </flux:heading>
            <flux:text class="mt-1">{{ $job->company->name }}</flux:text>
            <flux:text class="mt-1"><x-jobs.salary :job="$job" /></flux:text>
        </div>
        @if ($showStatus)
            <x-ui.status-badge :status="$job->status" />
        @endif
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.job-meta :job="$job" />
        <flux:button :href="$href" variant="ghost" wire:navigate>View details</flux:button>
    </div>
</x-ui.panel>
