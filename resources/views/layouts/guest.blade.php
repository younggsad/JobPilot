@props(['title' => null, 'landing' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>
<body class="jp-shell min-h-dvh antialiased">
    <div class="mx-auto flex min-h-dvh w-full max-w-7xl flex-col px-4 sm:px-6 lg:px-8">
        <header class="jp-glass mt-4 flex flex-wrap items-center justify-between gap-3 rounded-[1.75rem] px-5 py-4 sm:mt-6 sm:px-7">
            <x-app-logo href="{{ route('home') }}" wire:navigate />

            <nav aria-label="Main navigation" class="flex flex-wrap items-center gap-1 sm:gap-2">
                <flux:button :href="route('careers.index')" variant="ghost" wire:navigate>Careers</flux:button>
                @auth
                    <flux:button :href="route('dashboard')" variant="primary" wire:navigate>Dashboard</flux:button>
                @else
                    <flux:button :href="route('login')" variant="ghost" wire:navigate>Log in</flux:button>
                    @if (Route::has('register'))
                        <flux:button :href="route('register')" variant="primary" wire:navigate>Register</flux:button>
                    @endif
                @endauth
                <x-ui.theme-toggle />
            </nav>
        </header>

        <main class="{{ $landing ? 'flex flex-1 items-center py-4 sm:py-6' : 'flex-1 py-10 sm:py-16' }}">
            {{ $slot }}
        </main>
    </div>

    @fluxScripts
</body>
</html>
