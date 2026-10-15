<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Doctor extends Model
{
    use SoftDeletes;
    protected $fillable = ['user_id', 'specialization_id', 'license_number', 'qualification', 'experience_years', 'consultation_fee', 'phone', 'bio', 'is_active'];
    protected function casts(): array { return ['consultation_fee' => 'decimal:2', 'is_active' => 'boolean']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function specialization(): BelongsTo { return $this->belongsTo(Specialization::class); }
    public function schedules(): HasMany { return $this->hasMany(DoctorSchedule::class); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function consultations(): HasMany { return $this->hasMany(Consultation::class); }
}
