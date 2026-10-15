<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyService
{
    public function receiveStock(array $data, User $user): void
    {
        DB::transaction(function () use ($data, $user): void {
            $medicine = Medicine::query()->whereKey($data['medicine_id'])->lockForUpdate()->firstOrFail();
            $batch = $medicine->batches()->where('batch_number', $data['batch_number'])->first();
            if ($batch) {
                if ($batch->expires_on->toDateString() !== $data['expires_on']) { throw ValidationException::withMessages(['batch_number' => 'An existing batch number must use its original expiry date.']); }
                $batch->increment('quantity', (int) $data['quantity']);
            } else {
                $batch = $medicine->batches()->create(['supplier_id' => $data['supplier_id'] ?? null, 'batch_number' => $data['batch_number'], 'expires_on' => $data['expires_on'], 'quantity' => $data['quantity'], 'purchase_price' => $data['purchase_price'], 'selling_price' => $data['selling_price']]);
            }
            StockMovement::create(['medicine_id' => $medicine->id, 'batch_id' => $batch->id, 'user_id' => $user->id, 'type' => 'receive', 'quantity' => (int) $data['quantity'], 'notes' => $data['notes'] ?? null]);
        }, 3);
    }

    public function adjustStock(array $data, User $user): void
    {
        DB::transaction(function () use ($data, $user): void {
            $medicine = Medicine::query()->whereKey($data['medicine_id'])->lockForUpdate()->firstOrFail();
            $batch = $medicine->batches()->whereKey($data['batch_id'])->lockForUpdate()->firstOrFail();
            $delta = (int) $data['quantity'];
            if ($delta === 0 || ((int) $batch->quantity + $delta) < 0) {
                throw ValidationException::withMessages(['quantity' => 'Adjustment must be non-zero and cannot make the batch stock negative.']);
            }
            $batch->increment('quantity', $delta);
            StockMovement::create(['medicine_id' => $medicine->id, 'batch_id' => $batch->id, 'user_id' => $user->id, 'type' => 'adjustment', 'quantity' => $delta, 'notes' => $data['notes']]);
        }, 3);
    }

    public function dispense(Prescription $prescription, User $user): void
    {
        $alerts = DB::transaction(function () use ($prescription, $user): array {
            $prescription = Prescription::query()->with('items')->whereKey($prescription->id)->lockForUpdate()->firstOrFail();
            if ($prescription->status !== 'pending') { throw ValidationException::withMessages(['prescription' => 'This prescription has already been dispensed.']); }
            foreach ($prescription->items as $item) {
                $medicine = Medicine::query()->whereKey($item->medicine_id)->lockForUpdate()->firstOrFail();
                $remaining = (int) $item->quantity;
                $batches = $medicine->batches()->whereDate('expires_on', '>=', today())->where('quantity', '>', 0)->orderBy('expires_on')->lockForUpdate()->get();
                if ($batches->sum('quantity') < $remaining) { throw ValidationException::withMessages(['stock' => "Insufficient unexpired stock for {$medicine->name}."]); }
                foreach ($batches as $batch) {
                    if ($remaining === 0) { break; }
                    $used = min($remaining, (int) $batch->quantity);
                    $batch->decrement('quantity', $used);
                    StockMovement::create(['medicine_id' => $medicine->id, 'batch_id' => $batch->id, 'user_id' => $user->id, 'type' => 'dispense', 'quantity' => -$used, 'reference_type' => Prescription::class, 'reference_id' => $prescription->id]);
                    $remaining -= $used;
                }
            }
            $prescription->update(['status' => 'dispensed']);
            $alerts = [];
            foreach ($prescription->items->pluck('medicine_id')->unique() as $medicineId) {
                $medicine = Medicine::with('batches')->find($medicineId);
                $stock = $medicine->availableStock();
                if ($stock <= $medicine->reorder_level) { $alerts[] = [$medicine, $stock]; }
            }
            return $alerts;
        }, 3);
        if ($alerts !== []) {
            $staff = User::where('is_active', true)->whereHas('role', fn ($q) => $q->whereIn('name', ['super_admin', 'pharmacist']))->get();
            foreach ($alerts as [$medicine, $stock]) { $staff->each->notify(new LowStockNotification($medicine, $stock)); }
        }
    }
}
