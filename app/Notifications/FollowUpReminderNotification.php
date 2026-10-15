<?php

namespace App\Notifications;

use App\Models\Consultation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FollowUpReminderNotification extends Notification
{
    use Queueable;
    public function __construct(public Consultation $consultation) {}
    public function via(object $notifiable): array { return $notifiable->email ? ['database', 'mail'] : ['database']; }
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())->subject('MediCore follow-up reminder')->line('You have a clinic follow-up scheduled for '.$this->consultation->follow_up_date->format('M j, Y').'.')->line('Please contact the clinic if you need to change the appointment.');
    }
    public function toArray(object $notifiable): array
    {
        return ['consultation_id' => $this->consultation->id, 'follow_up_date' => $this->consultation->follow_up_date->toDateString(), 'message' => 'Your clinic follow-up is scheduled for '.$this->consultation->follow_up_date->format('M j, Y').'.'];
    }
}
