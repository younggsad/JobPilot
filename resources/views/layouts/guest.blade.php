@props(['title' => null, 'landing' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>
<body class="jp-shell min-h-dvh antialiased">
    <div class="mx-auto flex min-h-dvh w-full max-w-7xl flex-col px-4 sm:px-6 lg:px-8">
        <header class="jp-guest-header jp-glass mt-4 flex flex-wrap items-center justify-between gap-3 rounded-[1.75rem] px-5 py-4 sm:mt-6 sm:px-7">
            <x-app-logo href="{{ route('home') }}" wire:navigate />

            <nav
                aria-label="Main navigation"
                class="order-3 flex w-full flex-wrap items-center gap-2 sm:order-2 sm:ms-auto sm:w-auto"
            >
                <flux:button :href="route('careers.index')" variant="ghost" class="jp-guest-link" wire:navigate
                    >Careers</flux:button>
                @auth
                    <flux:button :href="route('dashboard')" variant="primary" class="jp-guest-link" wire:navigate
                        >Dashboard</flux:button>
                @else
                    <flux:button :href="route('login')" variant="ghost" class="jp-guest-link" wire:navigate
                        >Log in</flux:button>
                    @if (Route::has('register'))
                        <flux:button :href="route('register')" variant="primary" class="jp-guest-link" wire:navigate
                            >Register</flux:button>
                    @endif
                @endauth
            </nav>

            <div class="order-2 sm:order-3 sm:ms-2"><x-ui.theme-toggle /></div>
        </header>

        <main class="jp-guest-main {{ $landing ? 'flex flex-1 items-center py-4 sm:py-6' : 'flex-1 py-10 sm:py-16' }}">
            {{ $slot }}
        </main>
    </div>

    @fluxScripts
</body>
</html>
