<?php

use App\Enums\EmployerApplicationStatus;
use App\Enums\JobApplicationStatus;
use App\Enums\JobStatus;
use App\Models\EmployerApplication;
use App\Models\Job;
use App\Models\JobApplication;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Dashboard')] class extends Component
{
    /** @return array<int, array{label: string, value: int}> */
    #[Computed]
    public function metrics(): array
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            return [
                ['label' => 'Pending employer requests', 'value' => EmployerApplication::query()->where('status', EmployerApplicationStatus::Pending)->count()],
            ];
        }

        if ($user->isEmployer()) {
            return [
                ['label' => 'Companies', 'value' => $user->companies()->count()],
                ['label' => 'Published jobs', 'value' => Job::query()
                    ->available()
                    ->where('status', JobStatus::Published)
                    ->whereHas('company', fn ($query) => $query->where('user_id', $user->id))
                    ->count()],
                ['label' => 'New applications', 'value' => JobApplication::query()
                    ->visible()
                    ->where('status', JobApplicationStatus::Submitted)
                    ->whereHas('job.company', fn ($query) => $query->where('user_id', $user->id))
                    ->count()],
            ];
        }

        return [
            ['label' => 'My applications', 'value' => $user->jobApplications()->visible()->count()],
            ['label' => 'In progress', 'value' => $user->jobApplications()->visible()->whereIn('status', [
                JobApplicationStatus::InReview,
                JobApplicationStatus::Interview,
            ])->count()],
        ];
    }
}; ?>

<div class="w-full space-y-6">
    <x-ui.page-heading :title="'Welcome, '.auth()->user()->name" description="Manage your activity on JobPilot." />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($this->metrics as $metric)
            <div class="jp-panel rounded-3xl p-5 sm:p-6">
                <flux:text class="text-sm">{{ $metric['label'] }}</flux:text>
                <flux:heading size="xl" class="mt-2">{{ $metric['value'] }}</flux:heading>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @if (auth()->user()->isAdmin())
            <x-ui.navigation-card
                title="Employer applications"
                description="Review requests for employer access."
                :href="route('admin.employer-applications.index')"
                icon="shield-check"
            />
        @elseif (auth()->user()->isEmployer())
            <x-ui.navigation-card
                title="Companies"
                description="Manage your company profiles."
                :href="route('companies.index')"
                icon="building-office"
            />
            <x-ui.navigation-card
                title="Jobs"
                description="Create and manage your job listings."
                :href="route('jobs.index')"
                icon="briefcase"
            />
            <x-ui.navigation-card
                title="Incoming Applications"
                description="Review applications for your jobs."
                :href="route('incoming-applications.index')"
                icon="document-text"
            />
        @else
            <x-ui.navigation-card
                title="My Applications"
                description="Track your job applications."
                :href="route('applications.index')"
                icon="document-text"
            />
            <x-ui.navigation-card
                title="Employer access"
                description="Apply for permission to publish jobs."
                :href="route('employer-applications.index')"
                icon="clipboard-document-list"
            />
        @endif

        <x-ui.navigation-card
            title="Careers"
            description="Explore published job opportunities."
            :href="route('careers.index')"
            icon="magnifying-glass"
        />
        <x-ui.navigation-card
            title="Account settings"
            description="Manage your profile and account security."
            :href="route('profile.edit')"
            icon="cog-6-tooth"
        />
    </div>
</div>
