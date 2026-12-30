<?php

namespace App\Services\SavedJob;

use App\Models\Job;
use App\Models\User;
use App\Services\Job\JobAvailabilityLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveJobService
{
    public function __construct(private readonly JobAvailabilityLock $lock) {}

    public function execute(User $actor, int $jobId): void
    {
        DB::transaction(function () use ($actor, $jobId): void {
            $employee = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($employee)->authorize('manageSavedJobs', Job::class);

            $job = $this->lock->job($jobId);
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
