@props(['cancelHref', 'submitLabel'])

<div {{ $attributes->class('flex flex-wrap items-center justify-end gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-700') }}>
    <flux:button :href="$cancelHref" variant="ghost" wire:navigate>{{ __('Cancel') }}</flux:button>
    <flux:button type="submit" variant="primary">{{ $submitLabel }}</flux:button>
</div>
