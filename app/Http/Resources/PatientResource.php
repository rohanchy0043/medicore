<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'patient_number' => $this->patient_number, 'first_name' => $this->first_name, 'last_name' => $this->last_name, 'full_name' => $this->full_name, 'date_of_birth' => $this->date_of_birth?->toDateString(), 'gender' => $this->gender, 'phone' => $this->phone, 'email' => $this->email, 'address' => $this->address, 'blood_group' => $this->blood_group, 'allergies' => $this->allergies, 'medical_history' => $this->medical_history, 'chronic_conditions' => $this->chronic_conditions, 'emergency_contact' => ['name' => $this->emergency_contact_name, 'phone' => $this->emergency_contact_phone], 'created_at' => $this->created_at?->toIso8601String()];
    }
}
