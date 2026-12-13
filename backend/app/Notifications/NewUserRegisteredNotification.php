<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewUserRegisteredNotification extends Notification
{
    use Queueable;

    public function __construct(public User $registeredUser) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $role = ucfirst($this->registeredUser->role);

        return (new MailMessage)
            ->subject("New {$role} Registration: {$this->registeredUser->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("A new {$this->registeredUser->role} account has registered and is awaiting your confirmation.")
            ->line("Name: {$this->registeredUser->name}")
            ->line("Email: {$this->registeredUser->email}")
            ->action('Review Pending Registrations', url('/school/users'))
            ->line('Confirming the account will activate it and email an auto-generated numeric password to the user.');
    }
}
