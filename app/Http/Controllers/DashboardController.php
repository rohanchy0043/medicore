<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $role = $user->role?->name;
        $today = today();
        $data = ['role' => $role, 'cards' => [], 'appointments' => collect(), 'recent' => collect()];

        if ($role === 'doctor') {
            $doctor = $user->doctor()->first();
            $appointments = Appointment::with('patient')->where('doctor_id', $doctor?->id)->whereDate('starts_at', $today)->orderBy('starts_at')->get();
            $data['cards'] = [
                ['label' => "Today's appointments", 'value' => $appointments->count(), 'icon' => 'calendar'],
                ['label' => 'Upcoming', 'value' => Appointment::where('doctor_id', $doctor?->id)->where('starts_at', '>', now())->whereIn('status', Appointment::ACTIVE_STATUSES)->count(), 'icon' => 'clock'],
                ['label' => 'Consultations this month', 'value' => Consultation::where('doctor_id', $doctor?->id)->whereMonth('consulted_at', now()->month)->count(), 'icon' => 'clipboard'],
                ['label' => 'Patients seen', 'value' => Patient::whereHas('appointments', fn ($q) => $q->where('doctor_id', $doctor?->id)->where('status', 'completed'))->distinct()->count(), 'icon' => 'users'],
            ];
            $data['appointments'] = $appointments;
            $data['recent'] = Consultation::with('patient')->where('doctor_id', $doctor?->id)->latest('consulted_at')->limit(6)->get();
        } elseif ($role === 'receptionist') {
            $data['cards'] = [
                ['label' => 'New patients this month', 'value' => Patient::whereMonth('created_at', now()->month)->count(), 'icon' => 'users'],
                ["label" => "Today's appointments", 'value' => Appointment::whereDate('starts_at', $today)->count(), 'icon' => 'calendar'],
                ['label' => 'Waiting queue', 'value' => Appointment::whereDate('starts_at', $today)->whereIn('status', ['confirmed', 'checked_in'])->count(), 'icon' => 'clock'],
                ['label' => 'Open invoices', 'value' => Invoice::whereIn('status', ['unpaid', 'partially_paid'])->count(), 'icon' => 'receipt'],
            ];
            $data['appointments'] = Appointment::with(['patient', 'doctor.user'])->whereDate('starts_at', $today)->orderBy('starts_at')->get();
            $data['recent'] = Patient::latest()->limit(6)->get();
        } elseif ($role === 'pharmacist') {
            $low = Medicine::with('batches')->get()->filter(fn ($medicine) => $medicine->availableStock() <= $medicine->reorder_level);
            $data['cards'] = [
                ['label' => 'Pending prescriptions', 'value' => Prescription::where('status', 'pending')->count(), 'icon' => 'clipboard'],
                ['label' => 'Active medicines', 'value' => Medicine::where('is_active', true)->count(), 'icon' => 'capsule'],
                ['label' => 'Low stock items', 'value' => $low->count(), 'icon' => 'alert'],
                ['label' => 'Expired batches', 'value' => \App\Models\MedicineBatch::whereDate('expires_on', '<', $today)->where('quantity', '>', 0)->count(), 'icon' => 'calendar'],
            ];
            $data['recent'] = Prescription::with(['patient', 'doctor.user'])->where('status', 'pending')->latest()->limit(8)->get();
        } else {
            $data['cards'] = [
                ['label' => 'Total patients', 'value' => Patient::count(), 'icon' => 'users'],
                ['label' => 'Total doctors', 'value' => Doctor::count(), 'icon' => 'stethoscope'],
                ["label" => "Today's appointments", 'value' => Appointment::whereDate('starts_at', $today)->count(), 'icon' => 'calendar'],
                ['label' => 'Completed appointments', 'value' => Appointment::whereDate('starts_at', $today)->where('status', 'completed')->count(), 'icon' => 'clipboard'],
                ['label' => 'Pending appointments', 'value' => Appointment::whereIn('status', ['scheduled', 'confirmed'])->count(), 'icon' => 'clock'],
                ['label' => 'Cancelled today', 'value' => Appointment::whereDate('starts_at', $today)->where('status', 'cancelled')->count(), 'icon' => 'alert'],
                ['label' => 'Daily revenue', 'value' => number_format((float) Payment::whereDate('paid_at', $today)->selectRaw("SUM(CASE WHEN type = 'refund' THEN -amount ELSE amount END) as net_total")->value('net_total'), 2), 'icon' => 'cash'],
                ['label' => 'Monthly revenue', 'value' => number_format((float) Payment::whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year)->selectRaw("SUM(CASE WHEN type = 'refund' THEN -amount ELSE amount END) as net_total")->value('net_total'), 2), 'icon' => 'cash'],
                ['label' => 'Outstanding', 'value' => number_format((float) Invoice::whereIn('status', ['unpaid', 'partially_paid'])->selectRaw('SUM(total - paid_total) as balance')->value('balance'), 2), 'icon' => 'receipt'],
            ];
            $data['appointmentStats'] = Appointment::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->get();
            $data['appointments'] = Appointment::with(['patient', 'doctor.user'])->whereDate('starts_at', $today)->orderBy('starts_at')->limit(8)->get();
            $data['recent'] = Payment::with('invoice.patient')->latest('paid_at')->limit(8)->get();
            $data['revenue'] = collect(range(5, 0))->map(function (int $offset): array {
                $month = now()->startOfMonth()->subMonths($offset);
                return ['label' => $month->format('M'), 'total' => (float) Payment::whereMonth('paid_at', $month->month)->whereYear('paid_at', $month->year)->selectRaw("SUM(CASE WHEN type = 'refund' THEN -amount ELSE amount END) as net_total")->value('net_total')];
            });
        }

        return view('dashboard.index', $data);
    }
}
