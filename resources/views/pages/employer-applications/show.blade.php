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
        <x-ui.back-link :href="route('employer-applications.index')">Back to applications</x-ui.back-link>
    </div>

    <x-employer-applications.details :application="$application" />

    @if ($application->status === EmployerApplicationStatus::Pending)
        <div class="flex justify-end">
            <flux:modal.trigger name="confirm-cancel">
                <flux:button variant="danger"> Cancel application </flux:button>
            </flux:modal.trigger>
        </div>

        <x-modals.confirm-action
            name="confirm-cancel"
            title="Cancel employer application?"
            description="Are you sure you want to cancel this application? You will be able to submit a new application later."
            tone="warning"
            cancel-label="Keep application"
        >
            <flux:button variant="danger" wire:click="cancel" wire:loading.attr="disabled"
                >Confirm cancellation</flux:button>
        </x-modals.confirm-action>
    @endif
</div>
