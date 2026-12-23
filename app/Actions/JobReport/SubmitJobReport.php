<?php

namespace App\Actions\JobReport;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitJobReport
{
    public function execute(User $user, Job $job, string $reason): void
    {
        abort_unless($user->isEmployee() && $user->hasVerifiedEmail(), 403);

        DB::transaction(function () use ($user, $job, $reason): void {
            $currentJob = Job::query()->available()->lockForUpdate()->findOrFail($job->id);
            abort_unless($currentJob->status === JobStatus::Published, 404);

            $created = JobReport::query()->insertOrIgnore([
                'user_id' => $user->id,
                'job_id' => $currentJob->id,
                'job_title' => $currentJob->title,
                'reason' => $reason,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($created === 0) {
                throw ValidationException::withMessages(['reason' => 'You already reported this job.']);
            }
        }, attempts: 3);
    }
}
