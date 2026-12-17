<?php

use App\Enums\EmployerApplicationStatus;
use App\Models\EmployerApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Manage Employer Applications')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function applications(): LengthAwarePaginator
    {
        return EmployerApplication::query()
            ->with('user:id,name,email')
            ->orderByRaw(
                'CASE WHEN status = ? THEN 0 ELSE 1 END',
                [EmployerApplicationStatus::Pending->value]
            )
            ->latest()
            ->paginate(10);
    }
};
?>

<div class="w-full max-w-5xl space-y-6">
    <div>
        <flux:heading size="xl">Employer Applications</flux:heading>

        <flux:text class="mt-1"> Review and manage employer access requests. </flux:text>
    </div>

    <div class="space-y-4">
        @forelse ($this->applications as $application)
            <div wire:key="application-{{ $application->id }}" class="space-y-3 rounded-xl border p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <flux:heading size="base"> {{ $application->company_name }} </flux:heading>

                        <flux:text class="mt-1 text-sm">
                            Submitted by {{ $application->user->name }} ({{ $application->user->email }})
                        </flux:text>

                        <flux:text class="mt-1 text-xs text-zinc-500">
                            {{ $application->created_at->format('M d, Y H:i') }}
                        </flux:text>
                    </div>

                    @if ($application->status === EmployerApplicationStatus::Pending)
                        <flux:badge color="yellow">Pending</flux:badge>
                    @elseif ($application->status === EmployerApplicationStatus::Approved)
                        <flux:badge color="green">Approved</flux:badge>
                    @elseif ($application->status === EmployerApplicationStatus::Rejected)
                        <flux:badge color="red">Rejected</flux:badge>
                    @elseif ($application->status === EmployerApplicationStatus::Cancelled)
                        <flux:badge color="zinc">Cancelled</flux:badge>
                    @endif
                </div>

                @if ($application->company_website)
                    <flux:link href="{{ $application->company_website }}" target="_blank" rel="noopener noreferrer">
                        {{ $application->company_website }}
                    </flux:link>
                @endif

                @if ($application->description)
                    <flux:text class="text-sm"> {{ $application->description }} </flux:text>
                @endif

                <div class="flex justify-end">
                    <flux:button
                        :href="route('admin.employer-applications.show', $application)"
                        wire:navigate
                        variant="primary"
                    >
                        Review application
                    </flux:button>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed p-8 text-center">
                <flux:heading size="lg">No applications found</flux:heading>

                <flux:text class="mt-2"> There are no employer applications to review. </flux:text>
            </div>
        @endforelse

        {{ $this->applications->links() }}
    </div>
</div>
