<?php

namespace App\Policies;

use App\Models\Consultation;
use App\Models\User;

class ConsultationPolicy
{
    public function view(User $user, Consultation $consultation): bool
    {
        return $user->hasRole('super_admin') || ($user->hasRole('doctor') && $consultation->doctor?->user_id === $user->id);
    }
    public function create(User $user): bool { return $user->hasRole('doctor'); }
    public function update(User $user, Consultation $consultation): bool { return $user->hasRole('doctor') && $consultation->doctor?->user_id === $user->id; }
}
