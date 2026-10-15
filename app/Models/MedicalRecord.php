<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalRecord extends Model
{
    protected $fillable = ['patient_id', 'doctor_id', 'consultation_id', 'record_type', 'summary', 'details'];
    protected function casts(): array { return ['details' => 'array']; }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class)->withTrashed(); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function consultation(): BelongsTo { return $this->belongsTo(Consultation::class); }
}
