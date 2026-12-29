<?php

namespace App\Services\Job;

use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteJobService
{
    public function __construct(private readonly JobLifecycleLock $lock) {}

    public function execute(User $actor, Job $job): void
    {
        DB::transaction(function () use ($actor, $job): void {
            $current = $this->lock->authorize($actor, $job, 'delete');
            $current->delete();
        });
    }
}
