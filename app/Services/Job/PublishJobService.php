<?php

namespace App\Services\Job;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PublishJobService
{
    public function __construct(private readonly JobLifecycleLock $lock) {}

    public function execute(User $actor, Job $job): Job
    {
        return DB::transaction(function () use ($actor, $job): Job {
            $current = $this->lock->authorize($actor, $job, 'publish');
            $current->status = JobStatus::Published;
            $current->save();

            return $current;
        });
    }
}
