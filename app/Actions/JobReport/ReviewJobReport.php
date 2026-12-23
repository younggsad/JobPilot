<?php

namespace App\Actions\JobReport;

use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use App\Notifications\JobRemovedByModerator;
use App\Notifications\JobReportReviewed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewJobReport
{
    public function execute(User $admin, JobReport $report, bool $removeJob, string $reason): void
    {
        abort_unless($admin->isAdmin(), 403);

        DB::transaction(function () use ($admin, $report, $removeJob, $reason): void {
            $job = $report->job_id ? Job::query()->lockForUpdate()->find($report->job_id) : null;
            $currentReport = JobReport::query()->lockForUpdate()->findOrFail($report->id);

            if ($currentReport->status !== 'pending') {
                throw ValidationException::withMessages(['review_reason' => 'This report has already been reviewed.']);
            }

            if (! $removeJob) {
                $currentReport->update([
                    'status' => 'rejected',
                    'review_reason' => $reason,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]);
                $currentReport->user->notify(new JobReportReviewed($currentReport->job_title, 'rejected', $reason));

                return;
            }

            abort_unless($job && $currentReport->job_id === $job->id, 404);
            $job->load('company.user');

            $pendingReports = JobReport::query()
                ->where('job_id', $job->id)
                ->where('status', 'pending')
                ->with('user')
                ->lockForUpdate()
                ->get();

            foreach ($pendingReports as $pendingReport) {
                $pendingReport->update([
                    'status' => 'removed',
                    'review_reason' => $reason,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]);
                $pendingReport->user->notify(new JobReportReviewed($pendingReport->job_title, 'removed', $reason));
            }

            $job->company->user->notify(new JobRemovedByModerator($job->title, $reason));
            $job->delete();
        }, attempts: 3);
    }
}
