<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\ClinicService;
use App\Models\ClinicSetting;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Notifications\PaymentRecordedNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    private function authorizeBilling(Request $request): void { abort_unless($request->user()->hasRole(['super_admin', 'receptionist']), 403); }
    public function index(Request $request): View
    {
        $this->authorizeBilling($request);
        $query = Invoice::with('patient')
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->where(fn ($query) => $query->where('number', 'like', $term)->orWhereHas('patient', fn ($patient) => $patient->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)->orWhere('patient_number', 'like', $term)));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to')));
        $request->validate(['q' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', 'in:unpaid,partially_paid,paid,refunded'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        return view('billing.index', ['invoices' => $query->latest()->paginate(20)->withQueryString()]);
    }
    public function create(Request $request): View
    {
        $this->authorizeBilling($request);
        return view('billing.form', ['appointments' => Appointment::with('patient', 'doctor.user')->where('status', 'completed')->whereHas('consultation')->whereDoesntHave('invoices')->orderByDesc('starts_at')->limit(200)->get(), 'medicines' => Medicine::where('is_active', true)->with(['batches' => fn ($q) => $q->whereDate('expires_on', '>=', today())->where('quantity', '>', 0)->orderBy('expires_on')])->orderBy('name')->get(), 'services' => ClinicService::where('is_active', true)->orderBy('name')->get()]);
    }
    public function store(Request $request, BillingService $service, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeBilling($request);
        $data = $request->validate(['appointment_id' => ['required', 'exists:appointments,id'], 'discount' => ['nullable', 'numeric', 'min:0'], 'notes' => ['nullable', 'string', 'max:2000'], 'medicines' => ['sometimes', 'array'], 'medicines.*.medicine_id' => ['required', 'distinct', 'exists:medicines,id'], 'medicines.*.quantity' => ['required', 'integer', 'between:1,10000'], 'services' => ['sometimes', 'array'], 'services.*.clinic_service_id' => ['required', 'distinct', 'exists:clinic_services,id'], 'services.*.quantity' => ['required', 'integer', 'between:1,10000']]);
        $invoice = $service->create($data, $request->user()->id); $audit->log($request, 'invoice.created', $invoice);
        return redirect()->route('billing.show', $invoice)->with('success', 'Invoice created.');
    }
    public function show(Request $request, Invoice $invoice): View
    {
        $this->authorizeBilling($request);
        $methods = collect(explode(',', (string) ClinicSetting::valueFor('payment_methods', 'cash,card,bank_transfer,online')))->map(fn ($method) => Str::slug(trim($method), '_'))->filter()->unique()->values();
        return view('billing.show', ['invoice' => $invoice->load('patient', 'appointment.doctor.user', 'items', 'payments.receiver'), 'paymentMethods' => $methods]);
    }
    public function payment(Request $request, Invoice $invoice, BillingService $service, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeBilling($request);
        $methods = collect(explode(',', (string) ClinicSetting::valueFor('payment_methods', 'cash,card,bank_transfer,online')))->map(fn ($method) => Str::slug(trim($method), '_'))->filter()->unique()->values();
        $data = $request->validate(['amount' => ['required', 'numeric', 'gt:0'], 'method' => ['required', Rule::in($methods->all())], 'reference' => ['nullable', 'string', 'max:120'], 'notes' => ['nullable', 'string', 'max:1000']]);
        $payment = $service->recordPayment($invoice, $data, $request->user()->id); $audit->log($request, 'invoice.payment_received', $invoice, ['payment_id' => $payment->id, 'amount' => $payment->amount]);
        $payment->load('invoice.patient')->invoice->patient->notify(new PaymentRecordedNotification($payment));
        return back()->with('success', 'Payment recorded. Receipt '.$payment->receipt_number.'.');
    }
    public function refund(Request $request, Invoice $invoice, \App\Models\Payment $payment, BillingService $service, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeBilling($request);
        abort_unless($request->user()->hasRole('super_admin'), 403);
        $data = $request->validate(['amount' => ['required', 'numeric', 'gt:0'], 'notes' => ['nullable', 'string', 'max:1000']]);
        $refund = $service->recordRefund($invoice, $payment, $data, $request->user()->id);
        $audit->log($request, 'invoice.payment_refunded', $invoice, ['payment_id' => $payment->id, 'refund_id' => $refund->id, 'amount' => $refund->amount]);
        return back()->with('success', 'Refund recorded as '.$refund->receipt_number.'.');
    }
    public function pdf(Request $request, Invoice $invoice)
    {
        $this->authorizeBilling($request); $invoice->load('patient', 'appointment.doctor.user', 'items', 'payments');
        return Pdf::loadView('billing.pdf', compact('invoice'))->download('invoice-'.$invoice->number.'.pdf');
    }
    public function receipt(Request $request, \App\Models\Payment $payment)
    {
        $this->authorizeBilling($request); $payment->load('invoice.patient', 'invoice.items', 'receiver');
        return Pdf::loadView('billing.receipt', compact('payment'))->download('receipt-'.$payment->receipt_number.'.pdf');
    }
}
