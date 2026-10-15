<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\MedicalRecord;
use App\Services\AuditLogger;
use App\Services\ConsultationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsultationController extends Controller
{
    public function store(Request $request, ConsultationService $service, AuditLogger $audit): JsonResponse
    {
        $this->authorize('create', Consultation::class);
        $data = $request->validate(['appointment_id' => ['required', 'exists:appointments,id'], 'symptoms' => ['nullable', 'string'], 'diagnosis' => ['required', 'string', 'max:5000'], 'examination_notes' => ['nullable', 'string'], 'doctor_notes' => ['nullable', 'string', 'max:5000'], 'treatment_plan' => ['nullable', 'string'], 'follow_up_instructions' => ['nullable', 'string'], 'follow_up_date' => ['nullable', 'date', 'after_or_equal:today']]);
        $appointment = Appointment::findOrFail($data['appointment_id']); $consultation = $service->create($appointment, $request->user(), $data); $audit->log($request, 'consultation.created', $consultation);
        return response()->json(['data' => $consultation->load('patient', 'doctor.user', 'prescriptions.items.medicine')], 201);
    }
    public function show(Consultation $consultation): JsonResponse
    {
        $this->authorize('view', $consultation); return response()->json(['data' => $consultation->load('patient', 'doctor.user', 'prescriptions.items.medicine')]);
    }
    public function update(Request $request, Consultation $consultation, AuditLogger $audit): JsonResponse
    {
        $this->authorize('update', $consultation);
        $data = $request->validate(['symptoms' => ['sometimes', 'nullable', 'string'], 'diagnosis' => ['sometimes', 'required', 'string', 'max:5000'], 'examination_notes' => ['sometimes', 'nullable', 'string'], 'doctor_notes' => ['sometimes', 'nullable', 'string', 'max:5000'], 'treatment_plan' => ['sometimes', 'nullable', 'string'], 'follow_up_instructions' => ['sometimes', 'nullable', 'string'], 'follow_up_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:today']]);
        DB::transaction(function () use ($consultation, $data): void {
            $consultation->update($data);
            MedicalRecord::where('consultation_id', $consultation->id)->first()?->update(['summary' => $consultation->diagnosis, 'details' => ['symptoms' => $consultation->symptoms, 'examination_notes' => $consultation->examination_notes, 'doctor_notes' => $consultation->doctor_notes, 'treatment_plan' => $consultation->treatment_plan, 'follow_up_instructions' => $consultation->follow_up_instructions]]);
        });
        $audit->log($request, 'consultation.updated', $consultation, array_keys($data));
        return response()->json(['data' => $consultation->refresh()->load('patient', 'doctor.user')]);
    }
}
