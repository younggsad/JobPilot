<?php

use App\Models\JobApplication;
use App\Queries\JobApplicationsQuery;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Application Details')] class extends Component
{
    #[Locked]
    public JobApplication $application;

    public function mount(JobApplication $application, JobApplicationsQuery $query): void
    {
        $this->application = $query->findOwn(auth()->user(), $application->id);
        $this->authorize('view', $this->application);
    }

    public function hydrate(JobApplicationsQuery $query): void
    {
        $this->application = $query->findOwn(auth()->user(), $this->application->id);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <x-ui.back-link :href="route('applications.index')">Back to applications</x-ui.back-link>

    <x-ui.page-heading :title="$application->job->title" :description="$application->job->company->name" />

    <x-ui.panel class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <flux:heading size="lg">Your application</flux:heading>
            <x-ui.status-badge :status="$application->status" />
        </div>

        <flux:text class="text-sm">Submitted {{ $application->created_at->format('M d, Y') }}</flux:text>

        <div>
            <flux:heading size="sm">Cover letter</flux:heading>
            <flux:text class="mt-2 whitespace-pre-wrap">{{ $application->cover_letter }}</flux:text>
        </div>
    </x-ui.panel>
</div>
