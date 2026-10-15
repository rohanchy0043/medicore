<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineBatch extends Model
{
    protected $fillable = ['medicine_id', 'supplier_id', 'batch_number', 'expires_on', 'quantity', 'purchase_price', 'selling_price'];
    protected function casts(): array { return ['expires_on' => 'date', 'expiry_alert_sent_at' => 'datetime', 'purchase_price' => 'decimal:2', 'selling_price' => 'decimal:2']; }
    public function medicine(): BelongsTo { return $this->belongsTo(Medicine::class)->withTrashed(); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
}
