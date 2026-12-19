@props(['href'])

<flux:button :href="$href" variant="ghost" wire:navigate {{ $attributes }}> {{ $slot }} </flux:button>
