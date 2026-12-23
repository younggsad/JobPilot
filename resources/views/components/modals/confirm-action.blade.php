@props([
    'name',
    'title' => 'Confirm action?',
    'description' => 'Are you sure you want to continue?',
    'icon' => 'exclamation-triangle',
    'tone' => 'danger',
    'cancelLabel' => 'Cancel',
])

@php
    $iconClasses = match ($tone) {
        'warning' => 'bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
        'success' => 'bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-400',
        default => 'bg-red-100 text-red-600 dark:bg-red-500/10 dark:text-red-400',
    };
@endphp

<flux:modal :name="$name" {{ $attributes->class('w-full max-w-md') }}>
    <div class="space-y-5">
        <div class="flex items-start gap-4">
            <div class="flex size-11 shrink-0 items-center justify-center rounded-full {{ $iconClasses }}">
                <flux:icon :name="$icon" class="size-5" />
            </div>

            <div class="min-w-0 pt-0.5">
                <flux:heading size="lg"> {{ $title }} </flux:heading>

                <flux:text class="mt-2 leading-relaxed"> {{ $description }} </flux:text>
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
            @if (isset($cancelAction))
                {{ $cancelAction }}
            @else
                <flux:modal.close>
                    <flux:button variant="ghost">{{ $cancelLabel }}</flux:button>
                </flux:modal.close>
            @endif

            {{ $slot }}
        </div>
    </div>
</flux:modal>
