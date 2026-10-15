<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consultation extends Model
{
    protected $fillable = ['appointment_id', 'patient_id', 'doctor_id', 'symptoms', 'diagnosis', 'examination_notes', 'doctor_notes', 'treatment_plan', 'follow_up_instructions', 'follow_up_date', 'follow_up_reminded_at', 'consulted_at'];
    protected function casts(): array { return ['follow_up_date' => 'date', 'follow_up_reminded_at' => 'datetime', 'consulted_at' => 'datetime']; }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class)->withTrashed(); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function prescriptions(): HasMany { return $this->hasMany(Prescription::class); }
}
