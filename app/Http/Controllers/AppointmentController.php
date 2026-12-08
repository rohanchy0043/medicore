<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Services\AppointmentService;
use App\Services\AuditLogger;
use App\Notifications\AppointmentUpdatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function calendarEvents(Request $request)
    {
        $this->authorize('viewAny', Appointment::class);
        $data = $request->validate(['start' => ['required', 'date'], 'end' => ['required', 'date', 'after:start']]);
        $query = Appointment::with(['patient', 'doctor.user'])->where('starts_at', '<', $data['end'])->where('ends_at', '>', $data['start']);
        if ($request->user()->hasRole('doctor')) { $query->where('doctor_id', $request->user()->doctor()->value('id')); }
        return response()->json($query->get()->map(fn (Appointment $appointment) => ['id' => $appointment->id, 'title' => $appointment->patient->full_name.' · '.($appointment->doctor->user?->name ?? 'Doctor'), 'start' => $appointment->starts_at->toIso8601String(), 'end' => $appointment->ends_at->toIso8601String(), 'url' => route('appointments.show', $appointment), 'backgroundColor' => match ($appointment->status) { 'completed' => '#287451', 'cancelled', 'no_show' => '#a83a44', default => '#147d78' }, 'borderColor' => 'transparent']));
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Appointment::class);
        $query = Appointment::with(['patient', 'doctor.user'])->when($request->filled('date'), fn ($q) => $q->whereDate('starts_at', $request->date))->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));
        if ($request->user()->hasRole('doctor')) { $query->where('doctor_id', $request->user()->doctor()->value('id')); }
        return view('appointments.index', ['appointments' => $query->orderBy('starts_at')->paginate(20)->withQueryString(), 'doctors' => Doctor::with('user')->where('is_active', true)->get()]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Appointment::class);
        return view('appointments.form', ['appointment' => new Appointment(), 'patients' => Patient::orderBy('last_name')->get(), 'doctors' => Doctor::with('user', 'schedules')->where('is_active', true)->get()]);
    }

    public function store(Request $request, AppointmentService $service, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('create', Appointment::class);
        $appointment = $service->create($this->validated($request), $request->user()->id);
        $appointment->load('patient')->patient->notify(new AppointmentUpdatedNotification($appointment));
        $audit->log($request, 'appointment.created', $appointment);
        return redirect()->route('appointments.show', $appointment)->with('success', 'Appointment booked.');
    }

    public function show(Appointment $appointment): View
    {
        $this->authorize('view', $appointment);
        return view('appointments.show', ['appointment' => $appointment->load('patient', 'doctor.user', 'consultation.prescriptions.items.medicine')]);
    }

    public function edit(Request $request, Appointment $appointment): View
    {
        $this->authorize('update', $appointment);
        abort_unless($request->user()->hasRole(['super_admin', 'receptionist']), 403);
        return view('appointments.form', ['appointment' => $appointment, 'patients' => Patient::orderBy('last_name')->get(), 'doctors' => Doctor::with('user', 'schedules')->where('is_active', true)->get()]);
    }

    public function update(Request $request, Appointment $appointment, AppointmentService $service, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $appointment); abort_unless($request->user()->hasRole(['super_admin', 'receptionist']), 403);
        $appointment = $service->reschedule($appointment, $this->validated($request));
        $audit->log($request, 'appointment.rescheduled', $appointment);
        return redirect()->route('appointments.show', $appointment)->with('success', 'Appointment updated.');
    }

    public function status(Request $request, Appointment $appointment, AppointmentService $service, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $appointment);
        $data = $request->validate(['status' => ['required', 'in:scheduled,confirmed,checked_in,in_consultation,completed,cancelled,no_show']]);
        $service->changeStatus($appointment, $data['status']);
        if (in_array($data['status'], ['confirmed', 'cancelled'], true)) { $appointment->load('patient')->patient->notify(new AppointmentUpdatedNotification($appointment, $data['status'] === 'cancelled' ? 'Your clinic appointment has been cancelled.' : 'Your clinic appointment is confirmed.')); }
        $audit->log($request, 'appointment.status_changed', $appointment, $data);
        return back()->with('success', 'Appointment status updated.');
    }

    public function destroy(Request $request, Appointment $appointment, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('delete', $appointment); $appointment->update(['status' => 'cancelled']);
        $appointment->load('patient')->patient->notify(new AppointmentUpdatedNotification($appointment, 'Your clinic appointment has been cancelled.'));
        $audit->log($request, 'appointment.cancelled', $appointment);
        return redirect()->route('appointments.index')->with('success', 'Appointment cancelled and slot released.');
    }

    private function validated(Request $request): array
    {
        return $request->validate(['patient_id' => ['required', 'exists:patients,id'], 'doctor_id' => ['required', 'exists:doctors,id'], 'starts_at' => ['required', 'date', 'after:now'], 'reason' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string', 'max:2000']]);
    }
}
