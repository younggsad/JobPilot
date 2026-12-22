<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobRemovedByModerator extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $jobTitle, public string $reason)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'job_title' => $this->jobTitle,
            'reason' => $this->reason,
            'message' => 'Your job '.$this->jobTitle.' was removed after a report. Reason: '.$this->reason,
        ];
    }
}
