@props(['job', 'href', 'showStatus' => false])

<a
    href="{{ $href }}"
    wire:navigate
    {{ $attributes->class('jp-panel jp-panel-hover group block space-y-5 rounded-[1.5rem] p-6 sm:p-7') }}
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <flux:heading size="lg">{{ $job->title }}</flux:heading>
            <flux:text class="mt-1">{{ $job->company->name }}</flux:text>
            <flux:text class="mt-1"><x-jobs.salary :job="$job" /></flux:text>
        </div>
        @if ($showStatus)
            <x-ui.status-badge :status="$job->status" />
        @endif
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.job-meta :job="$job" />
        <span class="inline-flex items-center rounded-full bg-blue-50 px-4 py-2 text-sm font-medium text-blue-700 transition-colors group-hover:bg-blue-100 dark:bg-blue-400/10 dark:text-blue-200 dark:group-hover:bg-blue-400/20">
            View details
        </span>
    </div>
</a>
