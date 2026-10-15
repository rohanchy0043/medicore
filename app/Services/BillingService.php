<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicSetting;
use App\Models\ClinicService;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function create(array $data, int $userId): Invoice
    {
        return DB::transaction(function () use ($data, $userId): Invoice {
            $appointment = Appointment::with(['doctor', 'doctor.user', 'patient'])->whereKey($data['appointment_id'])->lockForUpdate()->firstOrFail();
            if ($appointment->status !== 'completed') { throw ValidationException::withMessages(['appointment_id' => 'An invoice can be issued after the consultation is completed.']); }
            if (! $appointment->consultation()->exists()) { throw ValidationException::withMessages(['appointment_id' => 'The appointment does not have a completed consultation record.']); }
            if (Invoice::where('appointment_id', $appointment->id)->exists()) { throw ValidationException::withMessages(['appointment_id' => 'An invoice already exists for this appointment.']); }
            $items = [];
            $subtotal = 0.0;
            $fee = (float) $appointment->doctor->consultation_fee;
            if ($fee > 0) {
                $items[] = ['description' => 'Consultation — '.$appointment->doctor->user?->name, 'quantity' => 1, 'unit_price' => $fee, 'line_total' => $fee];
                $subtotal += $fee;
            }
            foreach ($data['medicines'] ?? [] as $line) {
                $medicine = Medicine::query()->findOrFail($line['medicine_id']);
                $batches = $medicine->batches()->whereDate('expires_on', '>=', today())->where('quantity', '>', 0)->orderBy('expires_on')->get();
                if ($batches->sum('quantity') < (int) $line['quantity']) { throw ValidationException::withMessages(['medicines' => "Insufficient unexpired stock for {$medicine->name}."]); }
                $batch = $batches->first();
                $unit = (float) $batch->selling_price;
                $total = $unit * (int) $line['quantity'];
                $items[] = ['description' => $medicine->name, 'medicine_id' => $medicine->id, 'quantity' => (int) $line['quantity'], 'unit_price' => $unit, 'line_total' => $total];
                $subtotal += $total;
            }
            foreach ($data['services'] ?? [] as $line) {
                $service = ClinicService::query()->whereKey($line['clinic_service_id'])->lockForUpdate()->firstOrFail();
                if (! $service->is_active) { throw ValidationException::withMessages(['services' => "{$service->name} is not currently available."]); }
                $quantity = (int) $line['quantity'];
                $unit = (float) $service->price;
                $total = $unit * $quantity;
                $items[] = ['description' => $service->name, 'clinic_service_id' => $service->id, 'quantity' => $quantity, 'unit_price' => $unit, 'line_total' => $total];
                $subtotal += $total;
            }
            $discount = (float) ($data['discount'] ?? 0);
            if ($discount < 0 || $discount > $subtotal) { throw ValidationException::withMessages(['discount' => 'Discount must be between zero and the subtotal.']); }
            $taxPercent = (float) ClinicSetting::valueFor('tax_percent', env('CLINIC_TAX_PERCENT', 0));
            $taxAmount = round(($subtotal - $discount) * $taxPercent / 100, 2);
            $invoice = Invoice::create([
                'number' => strtoupper(ClinicSetting::valueFor('invoice_prefix', 'INV')).'-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)), 'patient_id' => $appointment->patient_id,
                'appointment_id' => $appointment->id, 'created_by' => $userId, 'currency' => ClinicSetting::valueFor('currency', env('CLINIC_CURRENCY', 'NPR')),
                'subtotal' => $subtotal, 'discount' => $discount, 'tax_percent' => $taxPercent, 'tax_amount' => $taxAmount,
                'total' => $subtotal - $discount + $taxAmount, 'notes' => $data['notes'] ?? null,
            ]);
            $invoice->items()->createMany($items);
            return $invoice->load('items');
        }, 3);
    }

    public function recordPayment(Invoice $invoice, array $data, int $userId): Payment
    {
        return DB::transaction(function () use ($invoice, $data, $userId): Payment {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) $data['amount'], 2);
            $balance = round((float) $invoice->total - (float) $invoice->paid_total, 2);
            if ($amount <= 0 || $amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'Payment must be positive and cannot exceed the outstanding balance.']);
            }
            $payment = Payment::create(['receipt_number' => 'RCT-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)), 'invoice_id' => $invoice->id, 'received_by' => $userId, 'amount' => $amount, 'method' => $data['method'], 'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null]);
            $paid = round((float) $invoice->paid_total + $amount, 2);
            $invoice->update(['paid_total' => $paid, 'status' => $paid >= (float) $invoice->total ? 'paid' : 'partially_paid']);
            return $payment;
        }, 3);
    }

    public function recordRefund(Invoice $invoice, Payment $payment, array $data, int $userId): Payment
    {
        return DB::transaction(function () use ($invoice, $payment, $data, $userId): Payment {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->whereKey($payment->id)->where('invoice_id', $invoice->id)->firstOrFail();
            if ($payment->type !== 'payment') { throw ValidationException::withMessages(['payment' => 'Only an original payment can be refunded.']); }
            $alreadyRefunded = (float) Payment::where('invoice_id', $invoice->id)->where('type', 'refund')->where('reference', $payment->receipt_number)->sum('amount');
            $amount = round((float) $data['amount'], 2);
            $available = round((float) $payment->amount - $alreadyRefunded, 2);
            if ($amount <= 0 || $amount > $available || $amount > (float) $invoice->paid_total) {
                throw ValidationException::withMessages(['amount' => 'Refund must be positive and cannot exceed the unrefunded payment amount.']);
            }
            $refund = Payment::create(['receipt_number' => 'RFD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)), 'invoice_id' => $invoice->id, 'received_by' => $userId, 'amount' => $amount, 'method' => $data['method'] ?? $payment->method, 'type' => 'refund', 'reference' => $payment->receipt_number, 'notes' => $data['notes'] ?? null]);
            $paid = round((float) $invoice->paid_total - $amount, 2);
            $invoice->update(['paid_total' => $paid, 'status' => $paid <= 0 ? 'refunded' : ($paid < (float) $invoice->total ? 'partially_paid' : 'paid')]);
            return $refund;
        }, 3);
    }
}
