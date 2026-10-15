<?php

namespace App\Notifications;

use App\Models\MedicineBatch;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MedicineExpiryNotification extends Notification
{
    use Queueable;
    public function __construct(public MedicineBatch $batch) {}
    public function via(object $notifiable): array { return ['database']; }
    public function toArray(object $notifiable): array
    {
        $batch = $this->batch->loadMissing('medicine');
        $expired = $batch->expires_on->lt(today());
        return ['batch_id' => $batch->id, 'medicine_id' => $batch->medicine_id, 'medicine' => $batch->medicine->name, 'batch_number' => $batch->batch_number, 'expires_on' => $batch->expires_on->toDateString(), 'quantity' => $batch->quantity, 'message' => $expired ? 'Medicine batch has expired and must not be dispensed.' : 'Medicine batch will expire within 30 days.'];
    }
}
