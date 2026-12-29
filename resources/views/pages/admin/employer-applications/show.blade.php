<?php

use App\Actions\EmployerApplication\ReviewEmployerApplication;
use App\Enums\EmployerApplicationStatus;
use App\Models\EmployerApplication;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Review Employer Application')] class extends Component
{
    #[Locked]
    public EmployerApplication $application;

    public string $rejection_reason = '';

    public function mount(EmployerApplication $application): void
    {
        $this->application = $application->load('user');
    }

    public function approve(ReviewEmployerApplication $action): void
    {
        $action->execute(
            auth()->user(),
            $this->application,
            EmployerApplicationStatus::Approved,
        );

        session()->flash('success', 'Application approved successfully.');

        $this->redirectRoute('admin.employer-applications.index', navigate: true);
    }

    public function reject(ReviewEmployerApplication $action): void
    {
        $validated = $this->validate([
            'rejection_reason' => ['required', 'string', 'max:5000'],
        ]);

        $action->execute(
            auth()->user(),
            $this->application,
            EmployerApplicationStatus::Rejected,
            $validated['rejection_reason'],
        );

        session()->flash('success', 'Application rejected successfully.');

        $this->redirectRoute('admin.employer-applications.index', navigate: true);
    }
};
?>

<div class="w-full max-w-3xl space-y-6">
    <div>
        <x-ui.back-link :href="route('admin.employer-applications.index')">Back to applications</x-ui.back-link>
    </div>

    <x-employer-applications.details :application="$application" :show-applicant="true" />

    @if ($application->status === EmployerApplicationStatus::Pending)
        <div class="jp-panel space-y-4 rounded-[1.5rem] p-6">
            <flux:heading size="lg">Review application</flux:heading>

            <form wire:submit="reject" class="space-y-4">
                <flux:textarea
                    wire:model="rejection_reason"
                    label="Rejection reason"
                    placeholder="Explain why this application is being rejected..."
                    rows="4"
                />

                @error('rejection_reason')
                    <flux:text class="text-sm text-red-600"> {{ $message }} </flux:text>
                @enderror

                <div class="flex flex-wrap justify-end gap-3">
                    <flux:modal.trigger name="confirm-approve">
                        <flux:button type="button" variant="primary"> Approve </flux:button>
                    </flux:modal.trigger>

                    <flux:button type="submit" variant="danger"> Reject </flux:button>
                </div>
            </form>
            <x-modals.confirm-action
                name="confirm-approve"
                title="Approve employer application?"
                description="This will grant employer access to the applicant and allow them to manage companies and job listings."
                icon="check-circle"
                tone="success"
            >
                <flux:button variant="primary" wire:click="approve" wire:loading.attr="disabled"
                    >Confirm approval</flux:button>
            </x-modals.confirm-action>
        </div>
    @endif
</div>
