@props(['job', 'showStatus' => false])

<div class="space-y-4">
    <x-ui.page-heading :title="$job->title" :description="$job->company->name" />

    <div class="flex flex-wrap items-center gap-2">
        @if ($showStatus)
            <x-ui.status-badge :status="$job->status" />
        @endif
        <x-ui.job-meta :job="$job" :show-location="false" />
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

    <div>
        <flux:heading size="sm">Salary</flux:heading>
        <flux:text class="mt-1"><x-jobs.salary :job="$job" /></flux:text>
    </div>

    <flux:separator />
    <flux:text>Created {{ $job->created_at->format('M d, Y') }}</flux:text>
</div>
