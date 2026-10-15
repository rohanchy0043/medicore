<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsultationService
{
    public function create(Appointment $appointment, User $user, array $data): Consultation
    {
        $doctor = $user->doctor()->firstOrFail();
        abort_unless($appointment->doctor_id === $doctor->id, 403);
        if (! in_array($appointment->status, ['checked_in', 'in_consultation'], true)) {
            throw ValidationException::withMessages(['appointment_id' => 'Check in the appointment before starting a consultation.']);
        }

        return DB::transaction(function () use ($appointment, $doctor, $data): Consultation {
            $appointment = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if ($appointment->consultation()->exists()) { throw ValidationException::withMessages(['appointment_id' => 'A consultation already exists for this appointment.']); }
            if (! in_array($appointment->status, ['checked_in', 'in_consultation'], true)) { throw ValidationException::withMessages(['appointment_id' => 'Check in the appointment before starting a consultation.']); }
            $consultation = Consultation::create([
                'appointment_id' => $appointment->id, 'patient_id' => $appointment->patient_id, 'doctor_id' => $doctor->id,
                'symptoms' => $data['symptoms'] ?? null, 'diagnosis' => $data['diagnosis'], 'examination_notes' => $data['examination_notes'] ?? null, 'doctor_notes' => $data['doctor_notes'] ?? null,
                'treatment_plan' => $data['treatment_plan'] ?? null, 'follow_up_instructions' => $data['follow_up_instructions'] ?? null,
                'follow_up_date' => $data['follow_up_date'] ?? null,
            ]);
            MedicalRecord::create(['patient_id' => $appointment->patient_id, 'doctor_id' => $doctor->id, 'consultation_id' => $consultation->id, 'record_type' => 'consultation', 'summary' => $data['diagnosis'], 'details' => ['symptoms' => $data['symptoms'] ?? null, 'examination_notes' => $data['examination_notes'] ?? null, 'doctor_notes' => $data['doctor_notes'] ?? null, 'treatment_plan' => $data['treatment_plan'] ?? null, 'follow_up_instructions' => $data['follow_up_instructions'] ?? null]]);
            $appointment->update(['status' => 'completed']);
            return $consultation;
        }, 3);
    }
}
