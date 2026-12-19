<?php

namespace App\Policies;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;

class JobPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Job $job): bool
    {
        return $this->ownsJob($user, $job);
    }

    public function create(User $user): bool
    {
        return $user->companies()->exists();
    }

    public function update(User $user, Job $job): bool
    {
        return $this->ownsJob($user, $job);
    }

    public function publish(User $user, Job $job): bool
    {
        return $this->ownsJob($user, $job)
            && $job->status === JobStatus::Draft;
    }

    public function close(User $user, Job $job): bool
    {
        return $this->ownsJob($user, $job)
            && $job->status === JobStatus::Published;
    }

    public function delete(User $user, Job $job): bool
    {
        return $this->ownsJob($user, $job);
    }

    private function ownsJob(User $user, Job $job): bool
    {
        return $job->company()
            ->where('user_id', $user->id)
            ->exists();
    }
}
