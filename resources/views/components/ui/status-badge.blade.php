@props(['status'])

@php
    $color = match ($status->value) {
        'pending' => 'yellow',
        'approved', 'published' => 'green',
        'rejected' => 'red',
        default => 'zinc',
    };
@endphp

<flux:badge :color="$color" {{ $attributes }}> {{ str($status->value)->replace('_', ' ')->title() }} </flux:badge>
