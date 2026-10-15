<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class Patient extends Model
{
    use HasFactory, SoftDeletes, Notifiable;
    protected $fillable = ['patient_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'phone', 'email', 'address', 'blood_group', 'allergies', 'medical_history', 'chronic_conditions', 'emergency_contact_name', 'emergency_contact_phone', 'created_by'];
    protected function casts(): array { return ['date_of_birth' => 'date']; }
    protected $appends = ['full_name'];
    public function getFullNameAttribute(): string { return trim($this->first_name.' '.$this->last_name); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function consultations(): HasMany { return $this->hasMany(Consultation::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
    public function documents(): HasMany { return $this->hasMany(MedicalDocument::class); }
}
