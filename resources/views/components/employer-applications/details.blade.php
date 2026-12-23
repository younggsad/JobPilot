@props(['application', 'showApplicant' => false])

<x-ui.panel class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <x-ui.page-heading
            :title="$application->company_name"
            :description="'Submitted '.$application->created_at->format($showApplicant ? 'M d, Y H:i' : 'M d, Y')"
        />
        <x-ui.status-badge :status="$application->status" />
    </div>

    <flux:separator />

    @if ($showApplicant)
        <div>
            <flux:heading size="sm">Applicant</flux:heading>
            <flux:text class="mt-1">{{ $application->user->name }}</flux:text>
            <flux:text>{{ $application->user->email }}</flux:text>
        </div>
    @endif

    <div>
        <flux:heading size="sm">Company website</flux:heading>
        @if ($application->company_website)
            <flux:link href="{{ $application->company_website }}" target="_blank" rel="noopener noreferrer">
                {{ $application->company_website }}
            </flux:link>
        @else
            <flux:text class="mt-1">Not provided</flux:text>
        @endif
    </div>

    <div>
        <flux:heading size="sm">Company description</flux:heading>
        <div class="mt-2 whitespace-pre-line">{{ $application->description ?: 'No description provided.' }}</div>
    </div>

    @if ($application->status === \App\Enums\EmployerApplicationStatus::Rejected)
        <div class="rounded-lg bg-red-50 p-4 dark:bg-red-950">
            <flux:heading size="sm">Rejection reason</flux:heading>
            <div class="mt-2 whitespace-pre-line">{{ $application->rejection_reason }}</div>
        </div>
    @endif

    @if ($application->reviewed_at)
        <div>
            <flux:heading size="sm">Reviewed at</flux:heading>
            <flux:text class="mt-1">{{ $application->reviewed_at->format('M d, Y H:i') }}</flux:text>
        </div>
    @endif
</x-ui.panel>
