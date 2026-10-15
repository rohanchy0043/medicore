<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        $expiresIn = (int) config('auth.verification.expire', 60);
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes($expiresIn),
            ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())],
        );

        return (new MailMessage)
            ->subject('Verify your MediCore email address')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Confirm your email address to finish setting up your MediCore account.')
            ->action('Verify email address', $url)
            ->line('This secure link expires in '.$expiresIn.' minutes. If you did not create this account, you can ignore this message.');
    }
}
