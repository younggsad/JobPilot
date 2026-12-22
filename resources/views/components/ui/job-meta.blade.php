@props(['job', 'showLocation' => true])

<div {{ $attributes->class('flex flex-wrap gap-2') }}>
    <flux:badge color="blue">{{ str($job->employment_type->value)->replace('_', ' ')->title() }}</flux:badge>
    <flux:badge color="green">{{ str($job->workplace_type->value)->replace('_', ' ')->title() }}</flux:badge>
    @if ($showLocation && $job->location)
        <flux:badge color="blue">{{ $job->location }}</flux:badge>
    @endif
</div>
