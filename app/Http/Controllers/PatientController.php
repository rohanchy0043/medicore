<?php

namespace App\Http\Controllers;

use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Patient::class);
        $query = Patient::query()->withCount('appointments')->when($request->filled('q'), function ($query) use ($request): void {
            $term = '%'.$request->string('q')->trim().'%';
            $query->where(fn ($q) => $q->where('patient_number', 'like', $term)->orWhere('first_name', 'like', $term)->orWhere('last_name', 'like', $term)->orWhere('phone', 'like', $term));
        });
        if ($request->user()->hasRole('doctor')) {
            $doctorId = $request->user()->doctor()->value('id');
            $query->whereHas('appointments', fn ($q) => $q->where('doctor_id', $doctorId));
        }
        return view('patients.index', ['patients' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function create(): View { $this->authorize('create', Patient::class); return view('patients.form', ['patient' => new Patient()]); }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('create', Patient::class);
        $data = $this->validated($request);
        $data['patient_number'] = 'PT-'.strtoupper(bin2hex(random_bytes(4)));
        $data['created_by'] = $request->user()->id;
        $patient = Patient::create($data);
        $audit->log($request, 'patient.created', $patient);
        return redirect()->route('patients.show', $patient)->with('success', 'Patient registered.');
    }

    public function show(Patient $patient): View
    {
        $this->authorize('view', $patient);
        $patient->load(['appointments' => fn ($q) => $q->with('doctor.user')->latest('starts_at'), 'consultations' => fn ($q) => $q->with('doctor.user', 'prescriptions.items.medicine')->latest('consulted_at'), 'invoices.payments']);
        return view('patients.show', ['patient' => $patient, 'timeline' => MedicalRecord::with('doctor.user')->where('patient_id', $patient->id)->latest()->get()]);
    }

    public function edit(Patient $patient): View { $this->authorize('update', $patient); return view('patients.form', compact('patient')); }

    public function update(Request $request, Patient $patient, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $patient); $patient->update($this->validated($request));
        $audit->log($request, 'patient.updated', $patient);
        return redirect()->route('patients.show', $patient)->with('success', 'Patient details updated.');
    }

    public function destroy(Request $request, Patient $patient, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('delete', $patient); $patient->delete(); $audit->log($request, 'patient.archived', $patient);
        return redirect()->route('patients.index')->with('success', 'Patient archived.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'], 'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', 'string', 'max:30'], 'phone' => ['required', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'], 'blood_group' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'allergies' => ['nullable', 'string', 'max:5000'], 'medical_history' => ['nullable', 'string', 'max:5000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'], 'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
        ]);
    }
}
