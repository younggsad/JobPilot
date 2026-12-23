@props(['href'])

<flux:button :href="$href" variant="ghost" icon="arrow-left" wire:navigate {{ $attributes }}> {{ $slot }} </flux:button>
