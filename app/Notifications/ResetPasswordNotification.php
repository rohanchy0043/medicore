<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(private readonly string $token) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false));

        return (new MailMessage)
            ->subject('Reset your MediCore password')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('We received a request to reset your MediCore password.')
            ->action('Choose a new password', $url)
            ->line('This secure link expires in '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' minutes. If you did not request a reset, no action is needed.');
    }
}
