<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorSchedule extends Model
{
    protected $fillable = ['doctor_id', 'weekday', 'starts_at', 'ends_at', 'break_starts_at', 'break_ends_at', 'slot_minutes', 'is_available'];
    protected function casts(): array { return ['is_available' => 'boolean']; }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
}
