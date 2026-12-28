<?php

namespace App\Listeners;

use App\Events\JobListingRemovedByModerator;
use App\Models\User;
use App\Notifications\JobRemovedByModerator;

class NotifyEmployerOfJobRemoval
{
    public function handle(JobListingRemovedByModerator $event): void
    {
        $employer = User::query()->find($event->employerId);

        $employer?->notifyNow(new JobRemovedByModerator($event->jobTitle, $event->reason), ['database']);
    }
}
