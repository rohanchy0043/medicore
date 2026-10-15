<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentRecordedNotification extends Notification
{
    use Queueable;
    public function __construct(public Payment $payment) {}
    public function via(object $notifiable): array { return $notifiable->email ? ['mail', 'database'] : ['database']; }
    public function toMail(object $notifiable): MailMessage
    {
        $payment = $this->payment->loadMissing('invoice');
        return (new MailMessage())->subject('MediCore payment receipt')
            ->greeting('Hello '.$payment->invoice->patient->first_name.',')
            ->line('A payment of '.$payment->invoice->currency.' '.number_format($payment->amount, 2).' has been recorded for invoice '.$payment->invoice->number.'.')
            ->line('Receipt: '.$payment->receipt_number);
    }
    public function toArray(object $notifiable): array { return ['payment_id' => $this->payment->id, 'receipt_number' => $this->payment->receipt_number, 'invoice_id' => $this->payment->invoice_id, 'amount' => (float) $this->payment->amount, 'type' => $this->payment->type]; }
}
