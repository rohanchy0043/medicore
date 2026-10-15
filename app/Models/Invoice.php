<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = ['number', 'patient_id', 'appointment_id', 'created_by', 'status', 'currency', 'subtotal', 'discount', 'tax_percent', 'tax_amount', 'total', 'paid_total', 'notes'];
    protected function casts(): array { return ['subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'tax_percent' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total' => 'decimal:2', 'paid_total' => 'decimal:2']; }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class)->withTrashed(); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function items(): HasMany { return $this->hasMany(InvoiceItem::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function balance(): float { return max(0, (float) $this->total - (float) $this->paid_total); }
}
