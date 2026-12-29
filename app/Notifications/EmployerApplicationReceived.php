<?php

namespace App\Notifications;

use App\Enums\EmployerApplicationStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmployerApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $applicationId,
        public string $companyName,
    ) {
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the database representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'application_id' => $this->applicationId,
            'company_name' => $this->companyName,
            'message' => 'Your employer application has been received.',
            'status' => EmployerApplicationStatus::Pending->value,
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Employer application received - JobPilot')
            ->greeting('Application received')
            ->line('We received your request for employer access for '.$this->companyName.'.')
            ->line('The application is pending review. We will email you when a decision is made.')
            ->action('View your application', url('/employer-applications'));
    }
}
