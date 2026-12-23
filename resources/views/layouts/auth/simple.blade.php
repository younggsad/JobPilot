<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>
<body class="jp-shell min-h-dvh antialiased">
    <div class="flex min-h-dvh flex-col items-center justify-center p-3 sm:p-5">
        <div class="jp-glass flex w-full max-w-md flex-col gap-4 rounded-[2rem] p-5 sm:p-6">
            <div class="grid grid-cols-[1fr_auto_1fr] items-start">
                <span></span>
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                    <span class="mb-1 flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-100 dark:bg-blue-900/50">
                        <x-app-logo-icon class="size-9 fill-current text-black dark:text-white" />
                    </span>
                    <span class="sr-only">{{ config('app.name', 'Laravel') }}</span>
                </a>
                <div class="justify-self-end"><x-ui.theme-toggle /></div>
            </div>
            <div class="flex flex-col gap-4">{{ $slot }}</div>
        </div>
    </div>

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
</body>
</html>
