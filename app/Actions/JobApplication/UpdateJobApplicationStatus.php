<?php

namespace App\Actions\JobApplication;

use App\Enums\JobApplicationStatus;
use App\Models\JobApplication;
use App\Models\User;
use App\Notifications\JobApplicationStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateJobApplicationStatus
{
    public function execute(
        User $employer,
        JobApplication $application,
        JobApplicationStatus $nextStatus,
    ): JobApplication {
        return DB::transaction(function () use ($employer, $application, $nextStatus): JobApplication {
            $lockedApplication = JobApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            Gate::forUser($employer)->authorize('updateStatus', $lockedApplication);

            if (! $lockedApplication->status->canTransitionTo($nextStatus)) {
                throw ValidationException::withMessages([
                    'status' => 'This status transition is not allowed.',
                ]);
            }

            $lockedApplication->status = $nextStatus;
            $lockedApplication->save();

            $lockedApplication->load('job', 'user');
            $lockedApplication->user->notify(new JobApplicationStatusChanged(
                applicationId: $lockedApplication->id,
                jobTitle: $lockedApplication->job->title,
                status: $nextStatus,
            ));

            return $lockedApplication;
        }, attempts: 3);
    }
}
