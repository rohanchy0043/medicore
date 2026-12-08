<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'reference' => $this->reference, 'starts_at' => $this->starts_at?->toIso8601String(), 'ends_at' => $this->ends_at?->toIso8601String(), 'status' => $this->status, 'reason' => $this->reason, 'patient' => new PatientResource($this->whenLoaded('patient')), 'doctor' => new DoctorResource($this->whenLoaded('doctor'))];
    }
}
