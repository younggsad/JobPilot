<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-white text-zinc-900 dark:bg-zinc-900 dark:text-white">
    <main class="flex min-h-screen items-center justify-center px-6 py-12">
        <div class="w-full max-w-lg text-center">
            <p class="mb-3 text-lg font-semibold tracking-widest text-red-600 uppercase dark:text-red-400">Error 403</p>

            <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">Access denied</h1>

            <p class="mx-auto mt-5 max-w-md text-base leading-7 text-zinc-600 dark:text-zinc-400">
                You don't have permission to access this page. Please contact your administrator if you believe this is
                a mistake.
            </p>

            <div class="mt-10 flex flex-col justify-center gap-3 sm:flex-row">
                <flux:button variant="primary" icon="layout-grid" :href="route('dashboard')">
                    Go to Dashboard
                </flux:button>

                <flux:button variant="ghost" icon="arrow-left" onclick="history.back()"> Go back </flux:button>
            </div>
        </div>
    </main>
</body>
</html>
