<?php

use App\Actions\JobApplication\UpdateJobApplicationStatus;
use App\Enums\JobApplicationStatus;
use App\Models\JobApplication;
use App\Models\User;
use App\Queries\JobApplicationsQuery;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Incoming Application')] class extends Component
{
    #[Locked]
    public JobApplication $application;

    public function mount(JobApplication $application, JobApplicationsQuery $query): void
    {
        $this->application = $query->findIncoming(auth()->user(), $application->id);
    }

    public function hydrate(JobApplicationsQuery $query): void
    {
        $this->application = $query->findIncoming(auth()->user(), $this->application->id);
    }

    public function changeStatus(string $status, UpdateJobApplicationStatus $action): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $nextStatus = JobApplicationStatus::tryFrom($status);

        if ($nextStatus === null) {
            throw ValidationException::withMessages([
                'status' => 'Unknown application status.',
            ]);
        }

        $this->application = $action->execute($user, $this->application, $nextStatus);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <x-ui.back-link :href="route('incoming-applications.index')"> Back to incoming applications </x-ui.back-link>

    <x-ui.page-heading :title="$application->user->name" :description="$application->job->title" />

    <x-ui.panel class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <flux:heading size="lg">Application</flux:heading>
            <x-ui.status-badge :status="$application->status" />
        </div>

        <flux:text class="text-sm"> Submitted {{ $application->created_at->format('M d, Y') }} </flux:text>

        <div>
            <flux:heading size="sm">Cover letter</flux:heading>
            <flux:text class="mt-2 whitespace-pre-wrap"> {{ $application->cover_letter }} </flux:text>
        </div>

        @if (collect(JobApplicationStatus::cases())->contains(
            fn ($status) => $application->status->canTransitionTo($status)
        ))
            <div class="space-y-3">
                <flux:heading size="sm">Change status</flux:heading>

                <div class="flex flex-wrap gap-2">
                    @foreach (JobApplicationStatus::cases() as $nextStatus)
                        @if ($application->status->canTransitionTo($nextStatus))
                            <flux:button
                                variant="outline"
                                wire:click="changeStatus('{{ $nextStatus->value }}')"
                                wire:loading.attr="disabled"
                            >
                                {{ str($nextStatus->value)->replace('_', ' ')->title() }}
                            </flux:button>
                        @endif
                    @endforeach
                </div>

                @error('status')
                    <flux:text color="red">{{ $message }}</flux:text>
                @enderror
            </div>
        @endif
    </x-ui.panel>

    <x-ui.panel class="space-y-4">
        <flux:heading size="lg">Candidate Profile</flux:heading>
        <flux:text>City: {{ $application->user->city ?: 'Not provided' }}</flux:text>
        <flux:text>Contact: {{ $application->user->contact_details ?: 'Not provided' }}</flux:text>
        <div>
            <flux:heading size="sm">Experience</flux:heading>
            <flux:text class="mt-2 whitespace-pre-wrap">{{ $application->user->experience_summary ?: 'Not provided' }}</flux:text>
        </div>
        <div>
            <flux:heading size="sm">Skills</flux:heading>
            <flux:text class="mt-2 whitespace-pre-wrap">{{ $application->user->skills ?: 'Not provided' }}</flux:text>
        </div>
        <div>
            <flux:heading size="sm">Resume text</flux:heading>
            <flux:text class="mt-2 whitespace-pre-wrap">{{ $application->user->resume_text ?: 'Not provided' }}</flux:text>
        </div>
        @if ($application->user->resume_path)
            <flux:button :href="route('resumes.download', $application->user)">View resume PDF</flux:button>
        @endif
    </x-ui.panel>
</div>
