<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification
{
    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your MediCore password was changed')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('The password for your MediCore account was changed.')
            ->line('If you did not make this change, contact your clinic administrator immediately.');
    }
}
