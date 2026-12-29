<?php

namespace App\Services\SavedJob;

use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveJobService
{
    public function execute(User $actor, int $jobId): void
    {
        DB::transaction(function () use ($actor, $jobId): void {
            $employee = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($employee)->authorize('manageSavedJobs', Job::class);

            // Follow the employer → company → job lock order of job lifecycle commands.
            $source = Company::query()->whereRelation('jobs', 'job_listings.id', $jobId)->firstOrFail(['id', 'user_id']);
            $owner = User::query()->sharedLock()->findOrFail($source->user_id);
            $company = $owner->companies()->sharedLock()->findOrFail($source->id);
            $job = $company->jobs()->sharedLock()->findOrFail($jobId);
            Gate::forUser($employee)->authorize('save', $job);

            DB::table('saved_jobs')->insertOrIgnore([
                'user_id' => $employee->id,
                'job_id' => $job->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
