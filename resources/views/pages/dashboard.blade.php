<?php

use App\Queries\DashboardMetricsQuery;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Dashboard')] class extends Component
{
    private DashboardMetricsQuery $dashboard;

    public function boot(DashboardMetricsQuery $dashboard): void
    {
        $this->dashboard = $dashboard;
    }

    /** @return list<array{label: string, value: int}> */
    #[Computed]
    public function metrics(): array
    {
        return $this->dashboard->forUser(auth()->user());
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
