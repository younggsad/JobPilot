<?php

namespace App\Actions\JobApplication;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use App\Notifications\JobApplicationSubmitted;
use App\Services\Job\JobAvailabilityLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SubmitJobApplication
{
    public function __construct(private readonly JobAvailabilityLock $lock) {}

    public function execute(User $user, Job $job, string $coverLetter): JobApplication
    {
        $validated = Validator::make(
            ['cover_letter' => $coverLetter],
            ['cover_letter' => ['required', 'string', 'max:2000']],
        )->validate();

        return DB::transaction(function () use ($user, $job, $validated): JobApplication {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $lockedJob = $this->lock->job($job->id);

            Gate::forUser($user)->authorize('create', [JobApplication::class, $lockedJob]);

            if ($user->jobApplications()->where('job_id', $lockedJob->id)->exists()) {
                throw ValidationException::withMessages([
                    'cover_letter' => 'You have already applied for this job.',
                ]);
            }

            $application = $user->jobApplications()->create([
                'job_id' => $lockedJob->id,
                'cover_letter' => $validated['cover_letter'],
            ]);

            $lockedJob->company->user->notifyNow(new JobApplicationSubmitted(
                applicationId: $application->id,
                jobTitle: $lockedJob->title,
            ));

            return $application;
        }, attempts: 3);
    }
}
