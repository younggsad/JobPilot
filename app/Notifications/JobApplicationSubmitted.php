<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class JobApplicationSubmitted extends Notification
{
    public function __construct(
        public int $applicationId,
        public string $jobTitle,
    ) {}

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
            'message' => 'A candidate applied for your job.',
        ];
    }
}
