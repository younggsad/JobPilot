<x-layouts::guest title="Welcome" landing>
    <section class="grid w-full items-center gap-5 sm:gap-8 lg:grid-cols-[1.15fr_1fr] lg:gap-16">
        <div class="space-y-5 sm:space-y-7">
            <flux:badge color="blue" class="px-4 py-2">Your next chapter starts here</flux:badge>
            <h1 class="max-w-2xl text-5xl leading-[1.08] font-semibold tracking-tight text-slate-950 sm:text-6xl lg:text-7xl dark:text-white">
                Find your next <span class="text-blue-600 dark:text-blue-400">opportunity.</span>
            </h1>
            <flux:text class="max-w-lg text-lg leading-8">
                Explore jobs from employers and manage your hiring activity in one place.
            </flux:text>
            <div class="flex flex-wrap gap-3">
                <flux:button :href="route('careers.index')" variant="primary" wire:navigate>Browse jobs</flux:button>
                @auth
                    <flux:button :href="route('dashboard')" variant="outline" wire:navigate
                        >Go to dashboard</flux:button>
                @else
                    @if (Route::has('register'))
                        <flux:button :href="route('register')" variant="outline" wire:navigate
                            >Create account</flux:button>
                    @endif
                @endauth
            </div>
        </div>

        <div class="space-y-3 sm:space-y-5">
            <x-ui.navigation-card
                title="Find a job"
                description="Browse open positions and get to know the companies hiring."
                :href="route('careers.index')"
                icon="magnifying-glass"
            />
            @auth
                @if (auth()->user()->isEmployer())
                    <x-ui.navigation-card
                        title="Manage job listings"
                        description="Publish and manage opportunities for your companies."
                        :href="route('jobs.index')"
                        icon="briefcase"
                    />
                @elseif (auth()->user()->isAdmin())
                    <x-ui.navigation-card
                        title="Review employer access"
                        description="Manage employer applications."
                        :href="route('admin.employer-applications.index')"
                        icon="shield-check"
                    />
                @else
                    <x-ui.navigation-card
                        title="Hiring?"
                        description="Request employer access to manage companies and publish opportunities."
                        :href="route('employer-applications.index')"
                        icon="building-office"
                    />
                @endif
            @else
                <x-ui.navigation-card
                    title="Hiring?"
                    description="Sign in to manage your employer access and job listings."
                    :href="route('login')"
                    icon="building-office"
                />
            @endauth
        </div>
    </section>
</x-layouts::guest>
