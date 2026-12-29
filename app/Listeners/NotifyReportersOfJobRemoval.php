<?php

namespace App\Listeners;

use App\Enums\JobReportStatus;
use App\Events\JobListingRemovedByModerator;
use App\Models\User;
use App\Notifications\JobReportReviewed;

class NotifyReportersOfJobRemoval
{
    public function handle(JobListingRemovedByModerator $event): void
    {
        $reporters = User::query()
            ->whereIn('id', array_column($event->reports, 'userId'))
            ->get()
            ->keyBy('id');

        foreach ($event->reports as $report) {
            $reporter = $reporters->get($report['userId']);

            $reporter?->notifyNow(new JobReportReviewed($report['jobTitle'], JobReportStatus::Removed->value, $event->reason), ['database']);
        }
    }
}
