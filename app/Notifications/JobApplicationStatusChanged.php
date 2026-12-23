<?php

namespace App\Notifications;

use App\Enums\JobApplicationStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobApplicationStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $applicationId,
        public string $jobTitle,
        public JobApplicationStatus $status,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'application_id' => $this->applicationId,
            'job_title' => $this->jobTitle,
            'status' => $this->status->value,
            'message' => 'Your job application status changed to '.str_replace('_', ' ', $this->status->value).'.',
        ];
    }
}
