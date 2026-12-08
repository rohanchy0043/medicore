<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool { return $user->hasRole(['super_admin', 'doctor', 'receptionist']); }
    public function view(User $user, Patient $patient): bool
    {
        return $user->hasRole(['super_admin', 'receptionist']) || ($user->hasRole('doctor') && $patient->appointments()->whereHas('doctor', fn ($q) => $q->where('user_id', $user->id))->exists());
    }
    public function create(User $user): bool { return $user->hasRole(['super_admin', 'receptionist']); }
    public function update(User $user, Patient $patient): bool { return $this->view($user, $patient) && $user->hasRole(['super_admin', 'receptionist']); }
    public function delete(User $user, Patient $patient): bool { return $user->hasRole('super_admin'); }
}
