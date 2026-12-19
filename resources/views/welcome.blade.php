<x-layouts::guest title="Welcome">
    <section class="grid items-center gap-8 py-8 lg:grid-cols-[1.2fr_1fr] lg:gap-16 lg:py-16">
        <div>
            <h1 class="max-w-2xl text-4xl leading-tight font-semibold tracking-tight text-zinc-900 sm:text-5xl lg:text-6xl dark:text-white">
                Find your next opportunity.
            </h1>
            <flux:text class="mt-5 max-w-lg text-base leading-7">
                Explore jobs from employers and manage your hiring activity in one place.
            </flux:text>
            <div class="mt-7 flex flex-wrap gap-3">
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

        <div class="space-y-4">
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
