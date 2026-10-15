<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\StockMovement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        [$from, $to] = $this->dates($request);
        $appointments = Appointment::with('patient', 'doctor.user')->whereBetween('starts_at', [$from, $to])->latest('starts_at')->get();
        $payments = Payment::with('invoice.patient')->whereBetween('paid_at', [$from, $to])->latest('paid_at')->get();
        $net = fn ($rows) => $rows->sum(fn ($payment) => $payment->type === 'refund' ? -(float) $payment->amount : (float) $payment->amount);
        $driver = DB::connection()->getDriverName();
        $monthSql = $driver === 'sqlite' ? "strftime('%Y-%m', paid_at)" : "DATE_FORMAT(paid_at, '%Y-%m')";
        $patientMonthSql = $driver === 'sqlite' ? "strftime('%Y-%m', created_at)" : "DATE_FORMAT(created_at, '%Y-%m')";
        $registrationsByDay = DB::table('patients')->selectRaw('DATE(created_at) as period, COUNT(*) as total')->whereBetween('created_at', [$from, $to])->groupBy('period')->orderBy('period')->get();
        $registrationsByMonth = DB::table('patients')->selectRaw($patientMonthSql.' as period, COUNT(*) as total')->whereBetween('created_at', [$from, $to])->groupBy('period')->orderBy('period')->get();
        $revenueByDay = DB::table('payments')->selectRaw("DATE(paid_at) as period, SUM(CASE WHEN type = 'refund' THEN -amount ELSE amount END) as total")->whereBetween('paid_at', [$from, $to])->groupBy('period')->orderBy('period')->get();
        $revenueByMonth = DB::table('payments')->selectRaw($monthSql." as period, SUM(CASE WHEN type = 'refund' THEN -amount ELSE amount END) as total")->whereBetween('paid_at', [$from, $to])->groupBy('period')->orderBy('period')->get();
        $paymentMethods = DB::table('payments')->select('method')->selectRaw("COUNT(*) as transactions, SUM(CASE WHEN type = 'refund' THEN -amount ELSE amount END) as net_amount")->whereBetween('paid_at', [$from, $to])->groupBy('method')->orderBy('method')->get();
        $doctorPerformance = Doctor::with('user')->withCount([
            'appointments as period_appointments_count' => fn ($query) => $query->whereBetween('starts_at', [$from, $to]),
            'consultations as period_consultations_count' => fn ($query) => $query->whereBetween('consulted_at', [$from, $to]),
        ])->orderByDesc('period_appointments_count')->get();
        $stock = DB::table('medicines')->leftJoin('medicine_batches', function ($join): void {
            $join->on('medicines.id', '=', 'medicine_batches.medicine_id')->whereDate('medicine_batches.expires_on', '>=', today());
        })->select('medicines.id', 'medicines.name', 'medicines.reorder_level')->selectRaw('COALESCE(SUM(medicine_batches.quantity), 0) as available_stock')->groupBy('medicines.id', 'medicines.name', 'medicines.reorder_level')->orderBy('medicines.name')->get();
        $outstandingInvoices = Invoice::with('patient')->whereIn('status', ['unpaid', 'partially_paid'])->latest()->get();
        $data = [
            'from' => $from->toDateString(), 'to' => $to->toDateString(), 'appointments' => $appointments, 'payments' => $payments,
            'totalRevenue' => $net($payments), 'registrations' => Patient::whereBetween('created_at', [$from, $to])->count(),
            'consultationCount' => Consultation::whereBetween('consulted_at', [$from, $to])->count(),
            'outstanding' => $outstandingInvoices->sum(fn ($invoice) => $invoice->balance()),
            'outstandingInvoices' => $outstandingInvoices,
            'expiring' => MedicineBatch::with('medicine')->whereBetween('expires_on', [today(), today()->addDays(90)])->where('quantity', '>', 0)->orderBy('expires_on')->get(),
            'expired' => MedicineBatch::with('medicine')->whereDate('expires_on', '<', today())->where('quantity', '>', 0)->orderBy('expires_on')->get(),
            'movements' => StockMovement::with('medicine', 'user')->whereBetween('created_at', [$from, $to])->latest()->limit(100)->get(),
            'consultations' => Consultation::with('patient', 'doctor.user')->whereBetween('consulted_at', [$from, $to])->latest('consulted_at')->limit(100)->get(),
            'registrationsByDay' => $registrationsByDay, 'registrationsByMonth' => $registrationsByMonth,
            'revenueByDay' => $revenueByDay, 'revenueByMonth' => $revenueByMonth,
            'paymentMethods' => $paymentMethods, 'doctorPerformance' => $doctorPerformance, 'stock' => $stock,
        ];
        return view('reports.index', $data);
    }

    public function pdf(Request $request)
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        [$from, $to] = $this->dates($request);
        $appointments = Appointment::with('patient', 'doctor.user')->whereBetween('starts_at', [$from, $to])->orderBy('starts_at')->get();
        $payments = Payment::with('invoice.patient')->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get();
        $totalRevenue = $payments->sum(fn ($payment) => $payment->type === 'refund' ? -(float) $payment->amount : (float) $payment->amount);
        $consultationCount = Consultation::whereBetween('consulted_at', [$from, $to])->count();
        $patientCount = Patient::whereBetween('created_at', [$from, $to])->count();
        return Pdf::loadView('reports.pdf', compact('appointments', 'payments', 'from', 'to', 'totalRevenue', 'consultationCount', 'patientCount'))->download('medicore-report-'.$from->toDateString().'-'.$to->toDateString().'.pdf');
    }

    public function csv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        [$from, $to] = $this->dates($request);
        $rows = Appointment::with('patient', 'doctor.user')->whereBetween('starts_at', [$from, $to])->orderBy('starts_at')->get();
        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Date', 'Time', 'Patient', 'Doctor', 'Status', 'Reason']);
            foreach ($rows as $row) { fputcsv($out, [$row->reference, $row->starts_at->toDateString(), $row->starts_at->format('H:i'), $row->patient->full_name, $row->doctor->user?->name, $row->status, $row->reason]); }
            fclose($out);
        }, 'appointments-'.$from->toDateString().'-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    public function paymentsCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        [$from, $to] = $this->dates($request);
        $rows = Payment::with('invoice.patient')->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get();
        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Receipt', 'Date', 'Invoice', 'Patient', 'Type', 'Method', 'Amount']);
            foreach ($rows as $row) { fputcsv($out, [$row->receipt_number, $row->paid_at->toDateTimeString(), $row->invoice->number, $row->invoice->patient->full_name, $row->type, $row->method, ($row->type === 'refund' ? '-' : '').$row->amount]); }
            fclose($out);
        }, 'payments-'.$from->toDateString().'-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    private function dates(Request $request): array
    {
        $input = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        return [Carbon::parse($input['from'] ?? now()->startOfMonth())->startOfDay(), Carbon::parse($input['to'] ?? today())->endOfDay()];
    }
}
