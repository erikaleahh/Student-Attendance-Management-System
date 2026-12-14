<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationConfirmedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $temporaryPassword,
        public string $subjectText = 'Your Account Has Been Confirmed',
        public ?string $introLine = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $frontend = rtrim((string) (collect(config('cors.allowed_origins'))->first(fn ($o) => $o !== '*') ?? url('/')), '/');

        return (new MailMessage)
            ->subject($this->subjectText)
            ->greeting("Hello {$notifiable->name},")
            ->line($this->introLine ?? "Your {$notifiable->role} registration has been confirmed by an administrator.")
            ->line('You can now log in using the credentials below:')
            ->line("Email: {$notifiable->email}")
            ->line("Temporary Password: {$this->temporaryPassword}")
            ->action('Log in', "{$frontend}/")
            ->line('You will be asked to change this temporary password on your first login.');
    }
}
