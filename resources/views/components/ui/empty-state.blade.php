@props(['title', 'description', 'icon' => null])

<div {{ $attributes->class('jp-panel flex flex-col items-center rounded-[1.5rem] border-dashed px-6 py-14 text-center') }}>
    @if ($icon)
        <div class="mb-5 flex size-14 items-center justify-center rounded-2xl bg-blue-100 dark:bg-blue-400/15">
            <flux:icon :name="$icon" class="size-6 text-blue-700 dark:text-blue-200" />
        </div>
    @endif

    <flux:heading size="lg">{{ $title }}</flux:heading>
    <flux:text class="mt-2 max-w-md">{{ $description }}</flux:text>

    @if ($slot->isNotEmpty())
        <div class="mt-4 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
