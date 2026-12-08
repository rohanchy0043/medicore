<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Services\AuditLogger;
use App\Notifications\AppointmentUpdatedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AppointmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Appointment::class);
        $query = Appointment::with('patient', 'doctor.user')->when($request->filled('from'), fn ($q) => $q->where('starts_at', '>=', $request->date('from')))->when($request->filled('to'), fn ($q) => $q->where('starts_at', '<=', $request->date('to')->endOfDay()))->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));
        if ($request->user()->hasRole('doctor')) { $query->where('doctor_id', $request->user()->doctor()->value('id')); }
        return AppointmentResource::collection($query->orderBy('starts_at')->paginate(min(100, $request->integer('per_page', 20))));
    }
    public function store(Request $request, AppointmentService $service, AuditLogger $audit): JsonResponse
    {
        $this->authorize('create', Appointment::class); $data = $request->validate(['patient_id' => ['required', 'exists:patients,id'], 'doctor_id' => ['required', 'exists:doctors,id'], 'starts_at' => ['required', 'date', 'after:now'], 'reason' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string']]);
        $appointment = $service->create($data, $request->user()->id); $appointment->load('patient')->patient->notify(new AppointmentUpdatedNotification($appointment)); $audit->log($request, 'appointment.created', $appointment); return (new AppointmentResource($appointment->load('patient', 'doctor.user')))->response()->setStatusCode(201);
    }
    public function show(Appointment $appointment): AppointmentResource { $this->authorize('view', $appointment); return new AppointmentResource($appointment->load('patient', 'doctor.user')); }
    public function update(Request $request, Appointment $appointment, AppointmentService $service, AuditLogger $audit): AppointmentResource
    {
        $this->authorize('update', $appointment); abort_unless($request->user()->hasRole(['super_admin', 'receptionist']), 403);
        $data = $request->validate(['patient_id' => ['required', 'exists:patients,id'], 'doctor_id' => ['required', 'exists:doctors,id'], 'starts_at' => ['required', 'date', 'after:now'], 'reason' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string']]);
        $appointment = $service->reschedule($appointment, $data); $audit->log($request, 'appointment.rescheduled', $appointment); return new AppointmentResource($appointment->load('patient', 'doctor.user'));
    }
    public function status(Request $request, Appointment $appointment, AppointmentService $service, AuditLogger $audit): AppointmentResource
    {
        $this->authorize('update', $appointment); $data = $request->validate(['status' => ['required', 'in:scheduled,confirmed,checked_in,in_consultation,completed,cancelled,no_show']]);
        $appointment = $service->changeStatus($appointment, $data['status']);
        if (in_array($data['status'], ['confirmed', 'cancelled'], true)) { $appointment->load('patient')->patient->notify(new AppointmentUpdatedNotification($appointment, $data['status'] === 'cancelled' ? 'Your clinic appointment has been cancelled.' : 'Your clinic appointment is confirmed.')); }
        $audit->log($request, 'appointment.status_changed', $appointment, $data); return new AppointmentResource($appointment->load('patient', 'doctor.user'));
    }
    public function destroy(Request $request, Appointment $appointment, AuditLogger $audit): JsonResponse
    {
        $this->authorize('delete', $appointment); $appointment->update(['status' => 'cancelled']); $appointment->load('patient')->patient->notify(new AppointmentUpdatedNotification($appointment, 'Your clinic appointment has been cancelled.')); $audit->log($request, 'appointment.cancelled', $appointment); return response()->json(['data' => ['message' => 'Appointment cancelled.']]);
    }
}
