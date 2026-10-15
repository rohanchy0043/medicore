<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = ['invoice_id', 'description', 'medicine_id', 'clinic_service_id', 'quantity', 'unit_price', 'line_total'];
    protected function casts(): array { return ['unit_price' => 'decimal:2', 'line_total' => 'decimal:2']; }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class)->withTrashed(); }
    public function clinicService(): BelongsTo { return $this->belongsTo(ClinicService::class); }
}
