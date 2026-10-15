<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PatientController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Patient::class);
        $query = Patient::query()->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner->where('patient_number', 'like', '%'.$request->q.'%')->orWhere('first_name', 'like', '%'.$request->q.'%')->orWhere('last_name', 'like', '%'.$request->q.'%')->orWhere('phone', 'like', '%'.$request->q.'%')));
        if ($request->user()->hasRole('doctor')) { $query->whereHas('appointments', fn ($q) => $q->where('doctor_id', $request->user()->doctor()->value('id'))); }
        return PatientResource::collection($query->orderBy('last_name')->paginate(min(100, max(1, $request->integer('per_page', 20)))));
    }
    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        $this->authorize('create', Patient::class);
        $data = $this->validated($request); $data['patient_number'] = 'PT-'.strtoupper(bin2hex(random_bytes(4))); $data['created_by'] = $request->user()->id;
        $patient = Patient::create($data); $audit->log($request, 'patient.created', $patient); return (new PatientResource($patient))->response()->setStatusCode(201);
    }
    public function show(Patient $patient): PatientResource { $this->authorize('view', $patient); return new PatientResource($patient); }
    public function update(Request $request, Patient $patient, AuditLogger $audit): PatientResource
    {
        $this->authorize('update', $patient); $patient->update($this->validated($request)); $audit->log($request, 'patient.updated', $patient); return new PatientResource($patient->refresh());
    }
    public function destroy(Request $request, Patient $patient, AuditLogger $audit): JsonResponse
    {
        $this->authorize('delete', $patient); $patient->delete(); $audit->log($request, 'patient.archived', $patient); return response()->json(['data' => ['message' => 'Patient archived.']]);
    }
    private function validated(Request $request): array
    {
        return $request->validate(['first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'], 'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'], 'gender' => ['nullable', 'string', 'max:30'], 'phone' => ['required', 'string', 'max:40'], 'email' => ['nullable', 'email'], 'address' => ['nullable', 'string'], 'blood_group' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'], 'allergies' => ['nullable', 'string'], 'medical_history' => ['nullable', 'string'], 'chronic_conditions' => ['nullable', 'string', 'max:5000'], 'emergency_contact_name' => ['nullable', 'string', 'max:120'], 'emergency_contact_phone' => ['nullable', 'string', 'max:40']]);
    }
}
