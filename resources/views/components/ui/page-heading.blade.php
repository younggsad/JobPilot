@props(['title', 'description' => null])

<div {{ $attributes->class('flex flex-col gap-5 pb-2 sm:flex-row sm:items-center sm:justify-between') }}>
    <div class="min-w-0">
        <flux:heading size="xl" level="1">{{ $title }}</flux:heading>
        @if ($description)
            <flux:text class="mt-1">{{ $description }}</flux:text>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
