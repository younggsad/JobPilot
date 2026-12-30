<?php

namespace App\Services\Job;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CloseJobService
{
    public function __construct(private readonly JobLifecycleLock $lock) {}

    public function execute(User $actor, Job $job): Job
    {
        return DB::transaction(function () use ($actor, $job): Job {
            $current = $this->lock->authorize($actor, $job, 'close');
            $current->status = JobStatus::Closed;
            $current->save();

            return $current;
        });
    }
}
