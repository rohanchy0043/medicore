<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool { return $user->hasRole(['super_admin', 'doctor', 'receptionist']); }
    public function view(User $user, Appointment $appointment): bool
    {
        return $user->hasRole(['super_admin', 'receptionist']) || ($user->hasRole('doctor') && $appointment->doctor?->user_id === $user->id);
    }
    public function create(User $user): bool { return $user->hasRole(['super_admin', 'receptionist']); }
    public function update(User $user, Appointment $appointment): bool
    {
        return $user->hasRole(['super_admin', 'receptionist']) || ($user->hasRole('doctor') && $appointment->doctor?->user_id === $user->id);
    }
    public function delete(User $user, Appointment $appointment): bool { return $user->hasRole(['super_admin', 'receptionist']) && in_array($appointment->status, ['scheduled', 'confirmed'], true); }
}
