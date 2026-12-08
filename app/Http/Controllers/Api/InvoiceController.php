<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Notifications\PaymentRecordedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    private function authorizeBilling(Request $request): void { abort_unless($request->user()->hasRole(['super_admin', 'receptionist']), 403); }
    public function index(Request $request): JsonResponse
    {
        $this->authorizeBilling($request);
        $rows = Invoice::with('patient', 'items', 'payments')->latest()->paginate(min(100, max(1, $request->integer('per_page', 20))));
        return response()->json(['data' => $rows->getCollection()->map(fn ($invoice) => $this->transform($invoice)), 'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total()]]);
    }
    public function store(Request $request, BillingService $service, AuditLogger $audit): JsonResponse
    {
        $this->authorizeBilling($request); $data = $request->validate(['appointment_id' => ['required', 'exists:appointments,id'], 'discount' => ['nullable', 'numeric', 'min:0'], 'notes' => ['nullable', 'string'], 'medicines' => ['sometimes', 'array'], 'medicines.*.medicine_id' => ['required', 'distinct', 'exists:medicines,id'], 'medicines.*.quantity' => ['required', 'integer', 'between:1,10000']]);
        $invoice = $service->create($data, $request->user()->id); $audit->log($request, 'invoice.created', $invoice);
        return response()->json(['data' => $this->transform($invoice->load('patient', 'items', 'payments'))], 201);
    }
    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorizeBilling($request); return response()->json(['data' => $this->transform($invoice->load('patient', 'items', 'payments'))]);
    }
    public function payment(Request $request, Invoice $invoice, BillingService $service, AuditLogger $audit): JsonResponse
    {
        $this->authorizeBilling($request); $data = $request->validate(['amount' => ['required', 'numeric', 'gt:0'], 'method' => ['required', 'in:cash,card,bank_transfer,online'], 'reference' => ['nullable', 'string', 'max:120'], 'notes' => ['nullable', 'string']]);
        $payment = $service->recordPayment($invoice, $data, $request->user()->id); $audit->log($request, 'invoice.payment_received', $invoice, ['payment_id' => $payment->id, 'amount' => $payment->amount]);
        $payment->load('invoice.patient')->invoice->patient->notify(new PaymentRecordedNotification($payment));
        return response()->json(['data' => ['payment' => $payment, 'invoice' => $this->transform($invoice->fresh()->load('patient', 'items', 'payments'))]], 201);
    }
    private function transform(Invoice $invoice): array
    {
        return ['id' => $invoice->id, 'number' => $invoice->number, 'patient' => $invoice->patient, 'status' => $invoice->status, 'currency' => $invoice->currency, 'subtotal' => $invoice->subtotal, 'discount' => $invoice->discount, 'tax_percent' => $invoice->tax_percent, 'tax_amount' => $invoice->tax_amount, 'total' => $invoice->total, 'paid_total' => $invoice->paid_total, 'balance' => $invoice->balance(), 'items' => $invoice->items, 'payments' => $invoice->payments];
    }
}
