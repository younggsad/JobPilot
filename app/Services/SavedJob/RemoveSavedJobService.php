<?php

namespace App\Services\SavedJob;

use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RemoveSavedJobService
{
    public function execute(User $actor, int $jobId): void
    {
        DB::transaction(function () use ($actor, $jobId): void {
            $employee = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($employee)->authorize('manageSavedJobs', Job::class);

            $employee->savedJobs()->detach($jobId);
        });
    }
}
