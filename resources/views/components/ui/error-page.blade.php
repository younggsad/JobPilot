@props(['code', 'title', 'description'])

<x-layouts::guest :title="$title">
    <section class="mx-auto flex min-h-[65vh] max-w-lg flex-col items-center justify-center py-12 text-center">
        <flux:badge color="red">Error {{ $code }}</flux:badge>
        <h1 class="mt-4 text-3xl font-semibold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">
            {{ $title }}
        </h1>
        <flux:text class="mt-4 max-w-md">{{ $description }}</flux:text>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <flux:button variant="primary" :href="auth()->check() ? route('dashboard') : route('home')">
                {{ auth()->check() ? __('Go to Dashboard') : __('Go home') }}
            </flux:button>
            <flux:button variant="ghost" onclick="history.back()">Go back</flux:button>
        </div>
    </section>
</x-layouts::guest>
