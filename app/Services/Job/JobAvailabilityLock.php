<?php

namespace App\Services\Job;

use App\Models\Company;
use App\Models\Job;
use App\Models\User;

final class JobAvailabilityLock
{
    /** Call inside a transaction after locking the candidate. */
    public function job(int $id): Job
    {
        $source = Company::query()->whereRelation('jobs', 'job_listings.id', $id)->firstOrFail(['id', 'user_id']);
        $owner = User::query()->sharedLock()->findOrFail($source->user_id);
        $company = $owner->companies()->sharedLock()->findOrFail($source->id);
        $job = $company->jobs()->sharedLock()->findOrFail($id);

        return $job->setRelation('company', $company->setRelation('user', $owner));
    }
}
