<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentUpdatedNotification extends Notification
{
    use Queueable;
    public function __construct(public Appointment $appointment, public string $message = 'Your appointment has been scheduled.') {}
    public function via(object $notifiable): array { return $notifiable->email ? ['mail', 'database'] : ['database']; }
    public function toMail(object $notifiable): MailMessage
    {
        $appointment = $this->appointment->loadMissing('doctor.user');
        return (new MailMessage())->subject('MediCore appointment update')
            ->greeting('Hello '.$appointment->patient->first_name.',')
            ->line($this->message)
            ->line('Doctor: '.($appointment->doctor->user?->name ?? 'Clinic team'))
            ->line('When: '.$appointment->starts_at->format('D, M j, Y · g:i A'))
            ->line('Reference: '.$appointment->reference)
            ->line('Please contact the clinic if you need to change your appointment.');
    }
    public function toArray(object $notifiable): array
    {
        return ['appointment_id' => $this->appointment->id, 'reference' => $this->appointment->reference, 'starts_at' => $this->appointment->starts_at->toIso8601String(), 'status' => $this->appointment->status, 'message' => $this->message];
    }
}
