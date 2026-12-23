@props(['job'])

@php
    $formatSalary = static fn (string $amount): string => number_format(
        (float) $amount,
        str_ends_with($amount, '.00') ? 0 : 2,
        ',',
        ' ',
    );
@endphp

@if ($job->salary_min !== null && $job->salary_max !== null)
    {{ $formatSalary($job->salary_min) }} – {{ $formatSalary($job->salary_max) }} {{ $job->currency }}
@elseif ($job->salary_min !== null)
    From {{ $formatSalary($job->salary_min) }} {{ $job->currency }}
@elseif ($job->salary_max !== null)
    Up to {{ $formatSalary($job->salary_max) }} {{ $job->currency }}
@else
    Salary not specified
@endif
