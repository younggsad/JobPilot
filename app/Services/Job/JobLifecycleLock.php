<?php

namespace App\Services\Job;

use App\Models\Job;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

final class JobLifecycleLock
{
    /** Call inside the command transaction. */
    public function authorize(User $actor, Job $job, string $ability): Job
    {
        $owner = User::query()->lockForUpdate()->findOrFail($actor->id);
        $sourceId = $job->getRawOriginal('company_id');
        $company = $owner->companies()->whereKey($sourceId)->lockForUpdate()->first();
        $current = Job::query()->lockForUpdate()->findOrFail($job->id);

        if (! $company || $company->id !== $current->company_id) {
            throw new AuthorizationException;
        }

        Gate::forUser($owner)->authorize($ability, $current);

        return $current;
    }
}
