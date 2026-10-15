<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountSuspendedNotification extends Notification
{
    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('MediCore account access changed')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your MediCore account has been deactivated by a clinic administrator.')
            ->line('You can no longer sign in to clinic features. Contact your clinic administrator if you believe this was a mistake.');
    }
}
