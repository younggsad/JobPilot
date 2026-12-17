<?php

use App\Enums\EmployerApplicationStatus;
use App\Models\EmployerApplication;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Application Details')] class extends Component
{
    #[Locked]
    public EmployerApplication $application;

    public function mount(EmployerApplication $application): void
    {
        $this->application = auth()->user()
            ->employerApplications()
            ->findOrFail($application->id);
    }

    public function cancel(): void
    {
        abort_unless(
            $this->application->status === EmployerApplicationStatus::Pending,
            403
        );

        $this->application->update([
            'status' => EmployerApplicationStatus::Cancelled,
        ]);

        session()->flash('success', 'Employer application cancelled successfully.');

        $this->redirectRoute('employer-applications.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <div>
        <flux:button :href="route('employer-applications.index')" variant="ghost" wire:navigate>
            Back to applications
        </flux:button>
    </div>

    <div class="space-y-4">
        <div>
            <flux:heading size="xl"> {{ $application->company_name }} </flux:heading>

            <flux:text class="mt-1"> Submitted {{ $application->created_at->format('M d, Y') }} </flux:text>
        </div>

        <div>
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

        <flux:separator />

        <div>
            <flux:heading size="sm">Company website</flux:heading>

            @if ($application->company_website)
                <flux:link href="{{ $application->company_website }}" target="_blank">
                    {{ $application->company_website }}
                </flux:link>
            @else
                <flux:text class="mt-1 text-zinc-500"> Not provided </flux:text>
            @endif
        </div>

        <div>
            <flux:heading size="sm">Company description</flux:heading>

            <div class="mt-2 whitespace-pre-line">{{ $application->description ?: 'No description provided.' }}</div>
        </div>

        @if ($application->status === EmployerApplicationStatus::Rejected)
            <flux:separator />

            <div class="rounded-lg bg-red-50 p-4 dark:bg-red-950">
                <flux:heading size="sm">Rejection reason</flux:heading>

                <div class="mt-2 whitespace-pre-line">{{ $application->rejection_reason }}</div>
            </div>
        @endif

        @if ($application->reviewed_at)
            <flux:separator />

            <div>
                <flux:heading size="sm">Reviewed at</flux:heading>

                <flux:text class="mt-1"> {{ $application->reviewed_at->format('M d, Y H:i') }} </flux:text>
            </div>
        @endif
    </div>
    @if ($application->status === EmployerApplicationStatus::Pending)
        <div class="flex justify-end">
            <flux:modal.trigger name="confirm-cancel">
                <flux:button variant="danger"> Cancel application </flux:button>
            </flux:modal.trigger>
        </div>

        <flux:modal name="confirm-cancel" class="max-w-md">
            <div class="space-y-4">
                <flux:heading size="lg">Cancel employer application?</flux:heading>

                <flux:text>
                    Are you sure you want to cancel this application? You will be able to submit a new application
                    later.
                </flux:text>

                <div class="flex justify-end gap-3">
                    <flux:modal.close>
                        <flux:button variant="ghost">Keep application</flux:button>
                    </flux:modal.close>

                    <flux:button variant="danger" wire:click="cancel" wire:loading.attr="disabled">
                        Confirm cancellation
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
