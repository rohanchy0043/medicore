<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medicine extends Model
{
    use SoftDeletes;
    protected $fillable = ['category_id', 'name', 'brand', 'generic_name', 'manufacturer', 'sku', 'unit', 'reorder_level', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function category(): BelongsTo { return $this->belongsTo(MedicineCategory::class); }
    public function batches(): HasMany { return $this->hasMany(MedicineBatch::class); }
    public function stockMovements(): HasMany { return $this->hasMany(StockMovement::class); }
    public function availableStock(): int { return (int) $this->batches()->whereDate('expires_on', '>=', now()->toDateString())->sum('quantity'); }
}
