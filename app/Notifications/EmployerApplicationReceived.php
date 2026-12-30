<?php

namespace App\Notifications;

use App\Enums\EmployerApplicationStatus;
use Illuminate\Notifications\Messages\MailMessage;

class EmployerApplicationReceived extends EmployerApplicationNotification
{
    public function __construct(
        public int $applicationId,
        public string $companyName,
    ) {
        parent::__construct();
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
