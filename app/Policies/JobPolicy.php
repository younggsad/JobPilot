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
        return $user->isEmployer()
            && $user->hasVerifiedEmail()
            && $user->blocked_at === null
            && $user->companies()->whereNull('blocked_at')->exists();
    }

    public function update(User $user, Job $job): bool
    {
        return $user->isEmployer()
            && $user->hasVerifiedEmail()
            && $user->blocked_at === null
            && $this->ownsJob($user, $job);
    }

    public function publish(User $user, Job $job): bool
    {
        return $user->isEmployer()
            && $job->status === JobStatus::Draft
            && $this->ownsJob($user, $job);
    }

    public function close(User $user, Job $job): bool
    {
        return $user->isEmployer()
            && $job->status === JobStatus::Published
            && $this->ownsJob($user, $job);
    }

    public function save(User $user, Job $job): bool
    {
        return $user->isEmployee()
            && $user->hasVerifiedEmail()
            && $job->status === JobStatus::Published
            && Job::query()->available()->whereKey($job)->exists();
    }

    public function delete(User $user, Job $job): bool
    {
        return $this->ownsJob($user, $job);
    }

    private function ownsJob(User $user, Job $job): bool
    {
        return $job->company()
            ->where('user_id', $user->id)
            ->whereNull('blocked_at')
            ->exists();
    }
}
