<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalDocument extends Model
{
    protected $fillable = ['patient_id', 'uploaded_by', 'title', 'file_path', 'original_name', 'mime_type', 'file_size'];
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class)->withTrashed(); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
