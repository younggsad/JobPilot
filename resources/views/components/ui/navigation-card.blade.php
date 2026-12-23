@props(['title', 'description', 'href', 'icon'])

<a
    href="{{ $href }}"
    wire:navigate
    {{ $attributes->class('jp-panel jp-panel-hover flex flex-col rounded-[1.5rem] p-4 sm:min-h-44 sm:p-6') }}
>
    <div class="flex size-10 items-center justify-center rounded-2xl bg-blue-100 text-blue-700 sm:size-12 dark:bg-blue-400/15 dark:text-blue-200">
        <flux:icon :name="$icon" class="size-5" />
    </div>
    <flux:heading size="lg" class="mt-3 sm:mt-4">{{ $title }}</flux:heading>
    <flux:text class="mt-1">{{ $description }}</flux:text>
</a>
