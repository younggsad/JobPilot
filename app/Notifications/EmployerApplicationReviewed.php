<?php

namespace App\Notifications;

use App\Enums\EmployerApplicationStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmployerApplicationReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $applicationId,
        public string $companyName,
        public EmployerApplicationStatus $status,
        public ?string $rejectionReason = null,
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
            'status' => $this->status->value,
            'rejection_reason' => $this->rejectionReason,
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        if ($this->status === EmployerApplicationStatus::Approved) {
            return (new MailMessage)
                ->subject('Employer application approved - JobPilot')
                ->greeting('Your application was approved')
                ->line('Employer access for '.$this->companyName.' is ready. You can now manage company profiles and job listings.')
                ->action('Go to dashboard', url('/dashboard'));
        }

        return (new MailMessage)
            ->subject('Employer application update - JobPilot')
            ->greeting('Your application was not approved')
            ->line('We could not approve employer access for '.$this->companyName.'.')
            ->line('Reason: '.$this->rejectionReason)
            ->action('View your application', url('/employer-applications'));
    }
}
