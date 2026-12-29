<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function setBlocked(User $actor, User $user): bool
    {
        return $actor->isActiveAdmin() && ! $user->isAdmin();
    }

    public function downloadResume(User $viewer, User $candidate): Response
    {
        $ownsResume = $viewer->id === $candidate->id && $viewer->isEmployee();
        $hasApplication = $viewer->isEmployer() && $candidate->jobApplications()
            ->visible()
            ->whereHas('job.company', fn ($query) => $query->where('user_id', $viewer->id))
            ->exists();

        return $ownsResume || $hasApplication
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
