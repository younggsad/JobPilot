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
        <flux:button :href="route('admin.employer-applications.index')" variant="ghost" wire:navigate>
            Back to applications
        </flux:button>
    </div>

    <div class="space-y-6 rounded-xl border p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading size="xl"> {{ $application->company_name }} </flux:heading>

                <flux:text class="mt-1"> Submitted {{ $application->created_at->format('M d, Y H:i') }} </flux:text>
            </div>

            @if ($application->status === EmployerApplicationStatus::Pending)
                <flux:badge color="yellow">Pending</flux:badge>
            @elseif ($application->status === EmployerApplicationStatus::Approved)
                <flux:badge color="green">Approved</flux:badge>
            @else
                <flux:badge color="red">Rejected</flux:badge>
            @endif
        </div>

        <flux:separator />

        <div class="space-y-2">
            <flux:heading size="sm">Applicant</flux:heading>

            <flux:text>{{ $application->user->name }}</flux:text>
            <flux:text>{{ $application->user->email }}</flux:text>
        </div>

        <div class="space-y-2">
            <flux:heading size="sm">Company website</flux:heading>

            @if ($application->company_website)
                <flux:link href="{{ $application->company_website }}" target="_blank" rel="noopener noreferrer">
                    {{ $application->company_website }}
                </flux:link>
            @else
                <flux:text class="text-zinc-500">Not provided</flux:text>
            @endif
        </div>

        <div class="space-y-2">
            <flux:heading size="sm">Company description</flux:heading>

            <div class="whitespace-pre-line">{{ $application->description ?: 'No description provided.' }}</div>
        </div>

        @if ($application->status === EmployerApplicationStatus::Rejected)
            <div class="rounded-lg bg-red-50 p-4 dark:bg-red-950">
                <flux:heading size="sm">Rejection reason</flux:heading>

                <div class="mt-2 whitespace-pre-line">{{ $application->rejection_reason }}</div>
            </div>
        @endif

        @if ($application->reviewed_at)
            <div>
                <flux:heading size="sm">Reviewed at</flux:heading>

                <flux:text class="mt-1"> {{ $application->reviewed_at->format('M d, Y H:i') }} </flux:text>
            </div>
        @endif
    </div>

    @if ($application->status === EmployerApplicationStatus::Pending)
        <div class="space-y-4 rounded-xl border p-6">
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
            <flux:modal name="confirm-approve" class="max-w-md">
                <div class="space-y-4">
                    <flux:heading size="lg">Approve employer application?</flux:heading>

                    <flux:text>
                        This will grant employer access to the applicant and allow them to manage companies and job
                        listings.
                    </flux:text>

                    <div class="flex justify-end gap-3">
                        <flux:modal.close>
                            <flux:button variant="ghost">Cancel</flux:button>
                        </flux:modal.close>

                        <flux:button variant="primary" wire:click="approve" wire:loading.attr="disabled">
                            Confirm approval
                        </flux:button>
                    </div>
                </div>
            </flux:modal>
        </div>
    @endif
</div>
