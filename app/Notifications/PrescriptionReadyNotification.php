<?php

namespace App\Notifications;

use App\Models\Prescription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PrescriptionReadyNotification extends Notification
{
    use Queueable;
    public function __construct(public Prescription $prescription) {}
    public function via(object $notifiable): array { return ['database', 'mail']; }
    public function toMail(object $notifiable): MailMessage
    {
        $prescription = $this->prescription->loadMissing('patient');
        return (new MailMessage())->subject('MediCore prescription ready to dispense')->line('A new prescription for '.$prescription->patient->full_name.' is waiting in the pharmacy queue.')->line('Prescription #'.$prescription->id);
    }
    public function toArray(object $notifiable): array { return ['prescription_id' => $this->prescription->id, 'patient' => $this->prescription->patient->full_name, 'message' => 'A prescription is ready to dispense.']; }
}
