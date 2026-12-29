<?php

namespace App\Policies;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;

class JobApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isEmployee();
    }

    public function view(User $user, JobApplication $jobApplication): bool
    {
        return $user->isEmployee() && $jobApplication->user_id === $user->id;
    }

    public function create(User $user, Job $job): bool
    {
        return $user->isEmployee() && $user->hasVerifiedEmail() && $user->blocked_at === null && $job->status === JobStatus::Published
            && Job::query()->available()->whereKey($job)->exists();
    }

    public function updateStatus(User $user, JobApplication $jobApplication): bool
    {
        return $user->isEmployer()
            && $user->hasVerifiedEmail()
            && $user->blocked_at === null
            && JobApplication::query()->incomingFor($user)->whereKey($jobApplication)->exists();
    }
}
