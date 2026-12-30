<?php

namespace App\Notifications;

use App\Enums\JobReportStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobReportReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $jobTitle, public string $result, public string $reason)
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
            'result' => $this->result,
            'reason' => $this->reason,
            'message' => $this->result === JobReportStatus::Removed->value
                ? 'Your report about '.$this->jobTitle.' was accepted. The job was removed. Reason: '.$this->reason
                : 'Your report about '.$this->jobTitle.' was rejected. Reason: '.$this->reason,
        ];
    }
}
