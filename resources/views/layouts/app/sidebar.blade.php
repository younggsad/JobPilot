<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>
<body class="jp-shell min-h-screen antialiased">
    <flux:sidebar
        sticky
        collapsible="mobile"
        class="jp-glass m-0 rounded-none border-e-0! lg:sticky lg:top-5! lg:my-5 lg:ms-5 lg:me-3 lg:h-[calc(100dvh-2.5rem)] lg:max-h-[calc(100dvh-2.5rem)] lg:self-start lg:rounded-[1.75rem]"
    >
        <flux:sidebar.header>
            <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />

            <div class="ms-auto">
                <livewire:notifications.notification-dropdown />
            </div>

            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            <flux:sidebar.group :heading="__('Platform')" class="grid">
                <flux:sidebar.item
                    icon="home"
                    :href="route('dashboard')"
                    :current="request()->routeIs('dashboard')"
                    wire:navigate
                >
                    {{ __('Dashboard') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="magnifying-glass" :href="route('careers.index')" wire:navigate>
                    Careers
                </flux:sidebar.item>

                @if (auth()->user()->isAdmin())
                    <flux:sidebar.item
                        icon="shield-check"
                        :href="route('admin.employer-applications.index')"
                        :current="request()->routeIs('admin.employer-applications.*')"
                        wire:navigate
                    >
                        Admin Panel
                    </flux:sidebar.item>
                    <flux:sidebar.item
                        icon="users"
                        :href="route('admin.users.index')"
                        :current="request()->routeIs('admin.users.*')"
                        wire:navigate
                    >
                        Users
                    </flux:sidebar.item>
                    <flux:sidebar.item
                        icon="building-office"
                        :href="route('admin.companies.index')"
                        :current="request()->routeIs('admin.companies.*')"
                        wire:navigate
                    >
                        Manage Companies
                    </flux:sidebar.item>
                    <flux:sidebar.item
                        icon="flag"
                        :href="route('admin.job-reports.index')"
                        :current="request()->routeIs('admin.job-reports.*')"
                        wire:navigate
                    >
                        Job Reports
                    </flux:sidebar.item>
                    <flux:sidebar.item
                        icon="lifebuoy"
                        :href="route('admin.support.index')"
                        :current="request()->routeIs('admin.support.*')"
                        wire:navigate
                    >
                        Support
                    </flux:sidebar.item>
                @else
                    <flux:sidebar.item
                        icon="lifebuoy"
                        :href="route('support.index')"
                        :current="request()->routeIs('support.*')"
                        wire:navigate
                    >
                        Support
                    </flux:sidebar.item>
                    <flux:sidebar.item
                        icon="clipboard-document-list"
                        :href="route('employer-applications.index')"
                        :current="request()->routeIs('employer-applications.*')"
                        wire:navigate
                    >
                        Employer Applications
                    </flux:sidebar.item>

                    @if (auth()->user()->isEmployer())
                        <flux:sidebar.item
                            icon="building-office"
                            :href="route('companies.index')"
                            :current="request()->routeIs('companies.*')"
                            wire:navigate
                        >
                            Companies
                        </flux:sidebar.item>

                        <flux:sidebar.item
                            icon="briefcase"
                            :href="route('jobs.index')"
                            :current="request()->routeIs('jobs.*')"
                            wire:navigate
                        >
                            Jobs
                        </flux:sidebar.item>

                        <flux:sidebar.item
                            icon="document-text"
                            :href="route('incoming-applications.index')"
                            :current="request()->routeIs('incoming-applications.*')"
                            wire:navigate
                        >
                            Incoming Applications
                        </flux:sidebar.item>
                    @elseif (auth()->user()->isEmployee())
                        <flux:sidebar.item
                            icon="identification"
                            :href="route('candidate-profile.edit')"
                            :current="request()->routeIs('candidate-profile.*')"
                            wire:navigate
                        >
                            Candidate Profile
                        </flux:sidebar.item>
                        <flux:sidebar.item
                            icon="bookmark"
                            :href="route('saved-jobs.index')"
                            :current="request()->routeIs('saved-jobs.*')"
                            wire:navigate
                        >
                            Saved Jobs
                        </flux:sidebar.item>

                        <flux:sidebar.item
                            icon="document-text"
                            :href="route('applications.index')"
                            :current="request()->routeIs('applications.*')"
                            wire:navigate
                        >
                            My Applications
                        </flux:sidebar.item>
                    @endif
                @endif
            </flux:sidebar.group>
        </flux:sidebar.nav>

        <flux:spacer />

        <div class="flex items-center gap-3">
            <div class="jp-sidebar-account min-w-0 flex-1">
                <x-desktop-user-menu :name="auth()->user()->name" />
            </div>

            <x-ui.theme-toggle />
        </div>
    </flux:sidebar>

    <!-- Mobile User Menu -->
    <flux:header class="jp-mobile-header jp-glass m-3 gap-2 rounded-2xl px-3! lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" />

        <flux:spacer />

        <div class="flex items-center gap-2">
            <livewire:notifications.notification-dropdown />

            <x-ui.theme-toggle />

            <flux:dropdown position="top" align="end">
                <flux:profile icon-trailing="chevron-down" aria-label="Account menu">
                    <x-slot:avatar>
                        <x-ui.account-avatar :user="auth()->user()" />
                    </x-slot:avatar>
                </flux:profile>

                <flux:menu class="jp-account-menu">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <x-ui.account-avatar :user="auth()->user()" />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </div>
    </flux:header>

    {{ $slot }}

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
</body>
</html>
