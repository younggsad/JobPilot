<?php

namespace App\Actions\JobReport;

use App\Events\JobListingRemovedByModerator;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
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
            $job->load('company');

            $pendingReports = JobReport::query()
                ->where('job_id', $job->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->get();

            $reports = [];
            foreach ($pendingReports as $pendingReport) {
                $pendingReport->update([
                    'status' => 'removed',
                    'review_reason' => $reason,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]);
                $reports[] = [
                    'reportId' => $pendingReport->id,
                    'userId' => $pendingReport->user_id,
                    'jobTitle' => $pendingReport->job_title,
                ];
            }

            $event = new JobListingRemovedByModerator(
                jobId: $job->id,
                jobTitle: $job->title,
                employerId: $job->company->user_id,
                reason: $reason,
                reports: $reports,
            );

            $job->delete();

            event($event);
        }, attempts: 3);
    }
}
