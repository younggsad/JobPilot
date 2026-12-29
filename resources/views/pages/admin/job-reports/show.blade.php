<?php

use App\Actions\JobReport\ReviewJobReport;
use App\Enums\JobReportStatus;
use App\Models\JobReport;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Review Job Report')] class extends Component
{
    #[Locked]
    public JobReport $report;

    public string $review_reason = '';

    public function mount(JobReport $report): void
    {
        $this->report = $report->load('user', 'job');
    }

    public function reject(ReviewJobReport $action): void
    {
        $this->review($action, JobReportStatus::Rejected);
    }

    public function removeJob(ReviewJobReport $action): void
    {
        $this->review($action, JobReportStatus::Removed);
    }

    private function review(ReviewJobReport $action, JobReportStatus $decision): void
    {
        $reason = $this->validate(['review_reason' => ['required', 'string', 'max:2000']])['review_reason'];
        $action->execute(auth()->user(), $this->report, $decision, $reason);
        $this->redirectRoute('admin.job-reports.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <x-ui.back-link :href="route('admin.job-reports.index')">Back to job reports</x-ui.back-link>
    <x-ui.page-heading :title="$report->job_title" description="Candidate report" />
    <x-ui.panel class="space-y-4">
        <flux:text>Reported by {{ $report->user->name }} on {{ $report->created_at->format('M d, Y') }}</flux:text>
        <flux:text>Status: {{ ucfirst($report->status->value) }}</flux:text>
        <div>
            <flux:heading size="sm">Candidate's reason</flux:heading>
            <flux:text class="mt-2 whitespace-pre-wrap">{{ $report->reason }}</flux:text>
        </div>
        @if ($report->review_reason)
            <div>
                <flux:heading size="sm">Decision reason</flux:heading>
                <flux:text class="mt-2 whitespace-pre-wrap">{{ $report->review_reason }}</flux:text>
            </div>
        @endif
        @if ($report->job && $report->job->status === \App\Enums\JobStatus::Published)
            <flux:button :href="route('careers.show', $report->job)" wire:navigate>View job</flux:button>
        @endif
    </x-ui.panel>

    @if ($report->status === \App\Enums\JobReportStatus::Pending)
        <x-ui.panel class="space-y-4">
            <flux:heading size="lg">Review report</flux:heading>
            <flux:textarea wire:model="review_reason" label="Decision reason" rows="4" maxlength="2000" required />
            @error('review_reason')
                <flux:text color="red">{{ $message }}</flux:text>
            @enderror
            <div class="flex flex-wrap gap-3">
                <flux:button wire:click="reject">Reject report</flux:button>
                @if ($report->job)
                    <flux:modal.trigger name="remove-reported-job">
                        <flux:button variant="danger">Remove job</flux:button>
                    </flux:modal.trigger>
                @endif
            </div>
        </x-ui.panel>
        <x-modals.confirm-delete
            name="remove-reported-job"
            title="Remove job permanently?"
            description="This deletes the job, its applications and saved entries. All pending reporters will be notified."
        >
            <flux:button wire:click="removeJob" variant="danger">Remove job permanently</flux:button>
        </x-modals.confirm-delete>
    @endif
</div>
