<?php

use App\Enums\JobReportStatus;
use App\Models\JobReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Job Reports')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function reports(): LengthAwarePaginator
    {
        return JobReport::query()
            ->with('user:id,name')
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [JobReportStatus::Pending->value])
            ->latest()
            ->paginate(20);
    }
}; ?>

<div class="w-full max-w-5xl space-y-6">
    <x-ui.page-heading title="Job Reports" description="Review reports about published jobs." />
    <div class="space-y-4">
        @forelse ($this->reports as $report)
            <a
                href="{{ route('admin.job-reports.show', $report) }}"
                wire:navigate
                wire:key="report-{{ $report->id }}"
                class="jp-panel jp-panel-hover flex flex-wrap items-center justify-between gap-4 rounded-3xl p-6 text-inherit no-underline sm:p-7"
            >
                <div class="min-w-0 space-y-1">
                    <flux:heading size="lg">{{ $report->job_title }}</flux:heading>
                    <flux:text>Reported by {{ $report->user->name }}</flux:text>
                    <flux:text class="text-sm">{{ $report->created_at->format('M d, Y') }}</flux:text>
                </div>
                <flux:badge :color="$report->status === \App\Enums\JobReportStatus::Pending ? 'amber' : ($report->status === \App\Enums\JobReportStatus::Removed ? 'red' : 'zinc')">
                    {{ ucfirst($report->status->value) }}
                </flux:badge>
            </a>
        @empty
            <x-ui.empty-state
                title="No job reports"
                description="Reports from candidates will appear here."
                icon="flag"
            />
        @endforelse
        {{ $this->reports->links() }}
    </div>
</div>
