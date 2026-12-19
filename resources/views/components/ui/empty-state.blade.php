@props(['title', 'description', 'icon' => null])

<div {{ $attributes->class('flex flex-col items-center rounded-xl border border-dashed border-zinc-200 px-5 py-10 text-center dark:border-zinc-700') }}>
    @if ($icon)
        <div class="mb-4 flex size-11 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800">
            <flux:icon :name="$icon" class="size-5 text-zinc-500 dark:text-zinc-400" />
        </div>
    @endif

    <flux:heading size="lg">{{ $title }}</flux:heading>
    <flux:text class="mt-2 max-w-md">{{ $description }}</flux:text>

    @if ($slot->isNotEmpty())
        <div class="mt-4 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
