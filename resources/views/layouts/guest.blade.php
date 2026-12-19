<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-white antialiased dark:bg-zinc-900">
    <div class="mx-auto flex min-h-screen w-full max-w-6xl flex-col px-4 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 py-5 dark:border-zinc-700">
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
            </nav>
        </header>

        <main class="flex-1 py-8 sm:py-12">{{ $slot }}</main>

        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 py-5 dark:border-zinc-700">
            <flux:text>{{ config('app.name', 'JobPilot') }}</flux:text>
            <flux:link :href="route('careers.index')" wire:navigate>Browse jobs</flux:link>
        </footer>
    </div>

    @fluxScripts
</body>
</html>
