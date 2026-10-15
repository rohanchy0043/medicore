<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use SoftDeletes;
    public const ACTIVE_STATUSES = ['scheduled', 'confirmed', 'checked_in', 'in_consultation'];
    protected $fillable = ['reference', 'patient_id', 'doctor_id', 'created_by', 'starts_at', 'ends_at', 'status', 'reason', 'notes'];
    protected function casts(): array { return ['starts_at' => 'datetime', 'ends_at' => 'datetime']; }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class)->withTrashed(); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function consultation(): HasOne { return $this->hasOne(Consultation::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
}
