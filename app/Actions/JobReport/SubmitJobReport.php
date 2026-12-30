<?php

namespace App\Actions\JobReport;

use App\Enums\JobReportStatus;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use App\Services\Job\JobAvailabilityLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitJobReport
{
    public function __construct(private readonly JobAvailabilityLock $lock) {}

    public function execute(User $user, Job $job, string $reason): void
    {
        DB::transaction(function () use ($user, $job, $reason): void {
            $user = User::query()->sharedLock()->findOrFail($user->id);
            abort_unless($user->isActiveEmployee(), 403);

            $currentJob = $this->lock->job($job->id);
            abort_unless($currentJob->isPublishedAndAvailable(), 404);

            $created = JobReport::query()->insertOrIgnore([
                'user_id' => $user->id,
                'job_id' => $currentJob->id,
                'job_title' => $currentJob->title,
                'reason' => $reason,
                'status' => JobReportStatus::Pending->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($created === 0) {
                throw ValidationException::withMessages(['reason' => 'You already reported this job.']);
            }
        }, attempts: 3);
    }
}
