<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffInvitationNotification extends Notification
{
    public function __construct(private readonly string $token, private readonly int $expiresInDays) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('You are invited to MediCore')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your clinic administrator invited you to join MediCore as a '.($notifiable->role?->label ?? 'clinic staff member').'.')
            ->action('Accept invitation', route('invitations.accept', ['token' => $this->token]))
            ->line('This invitation expires in '.$this->expiresInDays.' days. Choose your password using the secure link above.');
    }
}
