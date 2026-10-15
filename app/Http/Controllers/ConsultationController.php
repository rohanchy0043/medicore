<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Consultation;
use App\Services\AuditLogger;
use App\Services\ConsultationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    public function create(Appointment $appointment): View
    {
        $this->authorize('create', Consultation::class);
        abort_unless($appointment->doctor?->user_id === request()->user()->id, 403);
        abort_if($appointment->consultation()->exists(), 409, 'This appointment already has a consultation.');
        return view('consultations.form', ['appointment' => $appointment->load('patient', 'doctor.user')]);
    }

    public function store(Request $request, Appointment $appointment, ConsultationService $service, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('create', Consultation::class);
        $data = $request->validate(['symptoms' => ['nullable', 'string', 'max:5000'], 'diagnosis' => ['required', 'string', 'max:5000'], 'examination_notes' => ['nullable', 'string', 'max:5000'], 'doctor_notes' => ['nullable', 'string', 'max:5000'], 'treatment_plan' => ['nullable', 'string', 'max:5000'], 'follow_up_instructions' => ['nullable', 'string', 'max:5000'], 'follow_up_date' => ['nullable', 'date', 'after_or_equal:today']]);
        $consultation = $service->create($appointment, $request->user(), $data);
        $audit->log($request, 'consultation.created', $consultation);
        return redirect()->route('appointments.show', $appointment)->with('success', 'Consultation saved to the patient record.');
    }

    public function show(Consultation $consultation): View
    {
        $this->authorize('view', $consultation);
        return view('consultations.show', ['consultation' => $consultation->load('patient', 'doctor.user', 'prescriptions.items.medicine')]);
    }
}
