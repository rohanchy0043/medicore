<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\User;
use App\Services\AuditLogger;
use App\Notifications\PrescriptionReadyNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrescriptionController extends Controller
{
    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate(['consultation_id' => ['required', 'exists:consultations,id'], 'notes' => ['nullable', 'string'], 'items' => ['required', 'array', 'min:1'], 'items.*.medicine_id' => ['required', 'distinct', 'exists:medicines,id'], 'items.*.dosage' => ['required', 'string', 'max:120'], 'items.*.frequency' => ['required', 'string', 'max:120'], 'items.*.duration_days' => ['required', 'integer', 'between:1,365'], 'items.*.quantity' => ['required', 'integer', 'between:1,10000'], 'items.*.instructions' => ['nullable', 'string']]);
        $consultation = Consultation::findOrFail($data['consultation_id']); $this->authorize('view', $consultation);
        abort_unless($request->user()->hasRole('doctor') && $consultation->doctor?->user_id === $request->user()->id, 403);
        $prescription = DB::transaction(function () use ($consultation, $data) {
            $prescription = $consultation->prescriptions()->create(['patient_id' => $consultation->patient_id, 'doctor_id' => $consultation->doctor_id, 'notes' => $data['notes'] ?? null]);
            $prescription->items()->createMany($data['items']); return $prescription;
        });
        User::whereHas('role', fn ($q) => $q->where('name', 'pharmacist'))->get()->each->notify(new PrescriptionReadyNotification($prescription));
        $audit->log($request, 'prescription.created', $prescription);
        return response()->json(['data' => $prescription->load('patient', 'doctor.user', 'items.medicine')], 201);
    }
    public function show(Request $request, Prescription $prescription): JsonResponse
    {
        abort_unless($request->user()->hasRole(['super_admin', 'doctor', 'pharmacist']), 403);
        if ($request->user()->hasRole('doctor')) { abort_unless($prescription->doctor?->user_id === $request->user()->id, 403); }
        return response()->json(['data' => $prescription->load('patient', 'doctor.user', 'items.medicine')]);
    }

    public function update(Request $request, Prescription $prescription, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasRole('doctor') && $prescription->doctor?->user_id === $request->user()->id, 403);
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000'], 'items' => ['required', 'array', 'min:1'], 'items.*.medicine_id' => ['required', 'distinct', 'exists:medicines,id'], 'items.*.dosage' => ['required', 'string', 'max:120'], 'items.*.frequency' => ['required', 'string', 'max:120'], 'items.*.duration_days' => ['required', 'integer', 'between:1,365'], 'items.*.quantity' => ['required', 'integer', 'between:1,10000'], 'items.*.instructions' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($prescription, $data): void {
            $locked = Prescription::query()->whereKey($prescription->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw \Illuminate\Validation\ValidationException::withMessages(['prescription' => 'Only pending prescriptions can be edited.']);
            }
            $locked->update(['notes' => $data['notes'] ?? null]);
            $locked->items()->delete();
            $locked->items()->createMany($data['items']);
        }, 3);
        $audit->log($request, 'prescription.updated', $prescription, ['item_count' => count($data['items'])]);
        return response()->json(['data' => $prescription->refresh()->load('patient', 'doctor.user', 'items.medicine')]);
    }

    public function pdf(Request $request, Prescription $prescription)
    {
        abort_unless($request->user()->hasRole(['super_admin', 'doctor', 'pharmacist']), 403);
        if ($request->user()->hasRole('doctor')) { abort_unless($prescription->doctor?->user_id === $request->user()->id, 403); }
        $prescription->load('patient', 'doctor.user', 'items.medicine');
        return Pdf::loadView('prescriptions.pdf', compact('prescription'))->download('prescription-'.$prescription->id.'.pdf');
    }
}
