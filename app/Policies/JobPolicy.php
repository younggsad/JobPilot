<?php

namespace App\Policies;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;

class JobPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActiveEmployer();
    }

    public function view(User $user, Job $job): bool
    {
        return $this->ownsJob($user, $job);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user)
            && $user->companies()->whereNull('blocked_at')->exists();
    }

    public function update(User $user, Job $job): bool
    {
        return $this->ownsJob($user, $job);
    }

    public function publish(User $user, Job $job): bool
    {
        return $job->status === JobStatus::Draft
            && $this->ownsJob($user, $job);
    }

    public function close(User $user, Job $job): bool
    {
        return $job->status === JobStatus::Published
            && $this->ownsJob($user, $job);
    }

    public function manageSavedJobs(User $user): bool
    {
        return $user->isActiveEmployee();
    }

    public function save(User $user, Job $job): bool
    {
        return $this->manageSavedJobs($user)
            && $job->isPublishedAndAvailable();
    }

    public function delete(User $user, Job $job): bool
    {
        return $this->ownsJob($user, $job);
    }

    private function ownsJob(User $user, Job $job): bool
    {
        return $this->viewAny($user) && $job->company()
            ->where('user_id', $user->id)
            ->whereNull('blocked_at')
            ->exists();
    }
}
