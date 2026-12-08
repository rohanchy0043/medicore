<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        [$from, $to] = $this->dates($request);
        $appointments = Appointment::with('patient', 'doctor.user')->whereBetween('starts_at', [$from->startOfDay(), $to->endOfDay()])->latest('starts_at')->get();
        $revenue = Payment::with('invoice.patient')->whereBetween('paid_at', [$from->startOfDay(), $to->endOfDay()])->latest('paid_at')->get();
        $data = ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'appointments' => $appointments, 'revenue' => $revenue, 'totalRevenue' => $revenue->sum(fn ($payment) => $payment->type === 'refund' ? -(float) $payment->amount : (float) $payment->amount), 'registrations' => Patient::whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->count(), 'outstanding' => Invoice::whereIn('status', ['unpaid', 'partially_paid'])->get()->sum(fn ($invoice) => $invoice->balance()), 'expiring' => MedicineBatch::with('medicine')->whereBetween('expires_on', [today(), today()->addDays(90)])->where('quantity', '>', 0)->get(), 'movements' => StockMovement::with('medicine', 'user')->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->latest()->limit(100)->get()];
        return view('reports.index', $data);
    }
    public function pdf(Request $request)
    {
        abort_unless($request->user()->hasRole('super_admin'), 403); [$from, $to] = $this->dates($request);
        $appointments = Appointment::with('patient', 'doctor.user')->whereBetween('starts_at', [$from, $to])->orderBy('starts_at')->get();
        $payments = Payment::with('invoice.patient')->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get();
        $totalRevenue = $payments->sum(fn ($payment) => $payment->type === 'refund' ? -(float) $payment->amount : (float) $payment->amount);
        return Pdf::loadView('reports.pdf', compact('appointments', 'payments', 'from', 'to', 'totalRevenue'))->download('medicore-report-'.$from->toDateString().'-'.$to->toDateString().'.pdf');
    }
    public function csv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403); [$from, $to] = $this->dates($request);
        $rows = Appointment::with('patient', 'doctor.user')->whereBetween('starts_at', [$from->startOfDay(), $to->endOfDay()])->orderBy('starts_at')->get();
        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w'); fputcsv($out, ['Reference', 'Date', 'Time', 'Patient', 'Doctor', 'Status', 'Reason']);
            foreach ($rows as $row) { fputcsv($out, [$row->reference, $row->starts_at->toDateString(), $row->starts_at->format('H:i'), $row->patient->full_name, $row->doctor->user?->name, $row->status, $row->reason]); }
            fclose($out);
        }, 'appointments-'.$from->toDateString().'-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }
    private function dates(Request $request): array
    {
        $input = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        return [Carbon::parse($input['from'] ?? now()->startOfMonth())->startOfDay(), Carbon::parse($input['to'] ?? today())->endOfDay()];
    }
}
