@props(['status'])

@php
    $color = match ($status->value) {
        'pending' => 'yellow',
        'approved', 'published', 'submitted' => 'green',
        'in_review' => 'amber',
        'rejected' => 'red',
        default => 'zinc',
    };
@endphp

<flux:badge :color="$color" {{ $attributes->class('rounded-full px-3 py-1') }}>
    {{ str($status->value)->replace('_', ' ')->title() }}
</flux:badge>
