<?php

namespace App\Actions\JobApplication;

use App\Enums\JobApplicationStatus;
use App\Models\JobApplication;
use App\Models\User;
use App\Notifications\JobApplicationStatusChanged;
use App\Services\Job\JobAvailabilityLock;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateJobApplicationStatus
{
    public function __construct(private readonly JobAvailabilityLock $lock) {}

    public function execute(
        User $employer,
        JobApplication $application,
        JobApplicationStatus $nextStatus,
    ): JobApplication {
        return DB::transaction(function () use ($employer, $application, $nextStatus): JobApplication {
            $candidate = User::query()->sharedLock()->findOrFail($application->user_id);
            $job = $this->lock->job($application->job_id);
            $owner = $job->company->user;
            if (! $owner->is($employer)) {
                throw new AuthorizationException;
            }

            $lockedApplication = $job->applications()
                ->where('user_id', $candidate->id)
                ->lockForUpdate()
                ->findOrFail($application->id);

            Gate::forUser($owner)->authorize('updateStatus', $lockedApplication);

            if (! $lockedApplication->status->canTransitionTo($nextStatus)) {
                throw ValidationException::withMessages([
                    'status' => 'This status transition is not allowed.',
                ]);
            }

            $lockedApplication->status = $nextStatus;
            $lockedApplication->save();

            $lockedApplication->setRelation('job', $job)->setRelation('user', $candidate);
            $candidate->notifyNow(new JobApplicationStatusChanged(
                applicationId: $lockedApplication->id,
                jobTitle: $lockedApplication->job->title,
                status: $nextStatus,
            ));

            return $lockedApplication;
        }, attempts: 3);
    }
}
