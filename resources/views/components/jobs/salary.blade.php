@props(['job'])

@if ($job->salary_min !== null && $job->salary_max !== null)
    {{ number_format((float) $job->salary_min, 2, '.', ',') }} – {{ number_format((float) $job->salary_max, 2, '.', ',') }} {{ $job->currency }}
@elseif ($job->salary_min !== null)
    From {{ number_format((float) $job->salary_min, 2, '.', ',') }} {{ $job->currency }}
@elseif ($job->salary_max !== null)
    Up to {{ number_format((float) $job->salary_max, 2, '.', ',') }} {{ $job->currency }}
@else
    Salary not specified
@endif
