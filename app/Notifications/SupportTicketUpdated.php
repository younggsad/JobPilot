<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class SupportTicketUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $ticketId, public string $subject, public bool $answered)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, int|string> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticketId,
            'message' => $this->answered
                ? 'Support replied to your request: '.$this->subject
                : 'New support request: '.$this->subject,
        ];
    }
}
