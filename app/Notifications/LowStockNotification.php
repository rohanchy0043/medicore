<?php

namespace App\Notifications;

use App\Models\Medicine;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    use Queueable;
    public function __construct(public Medicine $medicine, public int $stock) {}
    public function via(object $notifiable): array { return ['database', 'mail']; }
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())->subject('MediCore low stock alert')->line($this->medicine->name.' has '.$this->stock.' '.$this->medicine->unit.' remaining.')->line('Please review the pharmacy inventory.');
    }
    public function toArray(object $notifiable): array { return ['medicine_id' => $this->medicine->id, 'medicine' => $this->medicine->name, 'available_stock' => $this->stock, 'message' => 'Medicine stock is at or below its reorder level.']; }
}
