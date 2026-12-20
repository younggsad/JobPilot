<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verify your email address - JobPilot')
            ->greeting('Welcome to JobPilot, '.$notifiable->name.'!')
            ->line('Verify your email address to activate your account and start exploring opportunities.')
            ->action('Verify email address', $this->verificationUrl($notifiable))
            ->line('This link expires in '.config('auth.verification.expire', 60).' minutes.')
            ->line('If you did not create this account, you can ignore this message.');
    }
}
