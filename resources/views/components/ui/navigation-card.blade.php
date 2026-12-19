@props(['title', 'description', 'href', 'icon'])

<a
    href="{{ $href }}"
    wire:navigate
    {{ $attributes->class('flex min-h-40 flex-col rounded-xl border border-zinc-200 p-5 transition-colors hover:border-zinc-400 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent dark:border-zinc-700 dark:hover:border-zinc-500 dark:hover:bg-zinc-800') }}
>
    <div class="flex size-10 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
        <flux:icon :name="$icon" class="size-5 text-zinc-700 dark:text-zinc-300" />
    </div>
    <flux:heading size="lg" class="mt-4">{{ $title }}</flux:heading>
    <flux:text class="mt-1">{{ $description }}</flux:text>
</a>
