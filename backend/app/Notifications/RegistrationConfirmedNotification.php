<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationConfirmedNotification extends Notification
{
    use Queueable;

    public function __construct(public string $temporaryPassword) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Account Has Been Confirmed')
            ->greeting("Hello {$notifiable->name},")
            ->line("Your {$notifiable->role} registration has been confirmed by an administrator.")
            ->line('You can now log in using the credentials below:')
            ->line("Email: {$notifiable->email}")
            ->line("Temporary Password: {$this->temporaryPassword}")
            ->action('Log in', url('/login'))
            ->line('You will be asked to change this temporary password on your first login.');
    }
}
