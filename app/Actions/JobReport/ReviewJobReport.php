<?php

namespace App\Actions\JobReport;

use App\Enums\JobReportStatus;
use App\Events\JobListingRemovedByModerator;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use App\Notifications\JobReportReviewed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewJobReport
{
    public function execute(User $admin, JobReport $report, JobReportStatus $decision, string $reason): void
    {
        DB::transaction(function () use ($admin, $report, $decision, $reason): void {
            $admin = User::query()->sharedLock()->findOrFail($admin->id);
            abort_unless($admin->isActiveAdmin(), 403);
            if (! in_array($decision, [JobReportStatus::Rejected, JobReportStatus::Removed], true)) {
                throw ValidationException::withMessages(['review_reason' => 'Invalid review decision.']);
            }

            $job = $report->job_id ? Job::query()->lockForUpdate()->find($report->job_id) : null;
            $currentReport = JobReport::query()->lockForUpdate()->findOrFail($report->id);

            if ($currentReport->status !== JobReportStatus::Pending) {
                throw ValidationException::withMessages(['review_reason' => 'This report has already been reviewed.']);
            }

            $review = [
                'status' => $decision,
                'review_reason' => $reason,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ];

            if ($decision === JobReportStatus::Rejected) {
                $currentReport->update($review);
                $currentReport->user->notify(new JobReportReviewed($currentReport->job_title, $decision->value, $reason));

                return;
            }

            abort_unless($job && $currentReport->job_id === $job->id, 404);
            $job->load('company');

            $pendingReports = JobReport::query()
                ->where('job_id', $job->id)
                ->where('status', JobReportStatus::Pending)
                ->lockForUpdate()
                ->get();

            $reports = [];
            foreach ($pendingReports as $pendingReport) {
                $pendingReport->update($review);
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
