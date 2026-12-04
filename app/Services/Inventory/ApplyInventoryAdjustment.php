<?php

namespace App\Services\Inventory;

use App\Models\Inventory;
use App\Models\InventoryAdjustment;
use App\Models\InventoryAdjustmentItem;
use App\Models\StockBalance;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class ApplyInventoryAdjustment
{
    public function handle(InventoryAdjustment $adjustment, User $user): InventoryAdjustment
    {
        return DB::transaction(function () use ($adjustment, $user): InventoryAdjustment {
            $lockedAdjustment = InventoryAdjustment::query()
                ->lockForUpdate()
                ->with(['items.product'])
                ->whereKey($adjustment->getKey())
                ->firstOrFail();

            if ($lockedAdjustment->isCompleted()) {
                return $lockedAdjustment;
            }

            if (! in_array($lockedAdjustment->status, [InventoryAdjustment::STATUS_PENDING, InventoryAdjustment::STATUS_AUTHORIZED], true)) {
                throw new DomainException('Solo los ajustes pendientes pueden autorizarse.');
            }

            if ((int) $lockedAdjustment->warehouse_id !== (int) $user->warehouse_id) {
                throw new DomainException('El ajuste no pertenece a tu almacén.');
            }

            if ($lockedAdjustment->items->isEmpty()) {
                throw new DomainException('El ajuste debe contener al menos un producto.');
            }

            $lockedAdjustment->forceFill([
                'status' => InventoryAdjustment::STATUS_AUTHORIZED,
                'authorized_by' => $user->id,
                'authorized_at' => now(),
            ])->save();

            foreach ($lockedAdjustment->items as $item) {
                $this->applyItem($lockedAdjustment, $item, $user);
            }

            $lockedAdjustment->forceFill([
                'status' => InventoryAdjustment::STATUS_COMPLETED,
                'completed_at' => now(),
            ])->save();

            return $lockedAdjustment->refresh();
        }, 3);
    }

    private function applyItem(InventoryAdjustment $adjustment, InventoryAdjustmentItem $item, User $user): void
    {
        if (Inventory::query()->where('adjustment_item_id', $item->id)->exists()) {
            throw new DomainException('El ajuste ya generó movimientos de inventario.');
        }

        StockBalance::query()->upsert([[
            'warehouse_id' => $adjustment->warehouse_id,
            'product_id' => $item->product_id,
            'physical_quantity' => 0,
            'reserved_quantity' => 0,
            'updated_at' => now(),
        ]], ['warehouse_id', 'product_id'], []);

        $balance = StockBalance::query()
            ->where('warehouse_id', $adjustment->warehouse_id)
            ->where('product_id', $item->product_id)
            ->lockForUpdate()
            ->firstOrFail();

        $currentQuantity = round((float) $balance->physical_quantity, 3);
        $expectedQuantity = round((float) $item->quantity_before, 3);
        $newQuantity = round((float) $item->quantity_after, 3);
        $difference = round($newQuantity - $expectedQuantity, 3);

        if ($currentQuantity !== $expectedQuantity) {
            throw new DomainException("El stock de {$item->product->name} cambió desde que se capturó el ajuste. Revísalo antes de autorizar.");
        }

        if ($newQuantity < 0) {
            throw new DomainException("El ajuste de {$item->product->name} dejaría el stock en negativo.");
        }

        if ($newQuantity < round((float) $balance->reserved_quantity, 3)) {
            throw new DomainException("El ajuste de {$item->product->name} dejaría el stock físico por debajo de la cantidad reservada.");
        }

        $this->validateDifference($adjustment, $difference, $item->product->name);

        $quantityIn = max($difference, 0);
        $quantityOut = abs(min($difference, 0));
        $unitCost = round((float) $item->unit_cost, 4);

        $balance->update(['physical_quantity' => $newQuantity]);

        Inventory::create([
            'warehouse_id' => $adjustment->warehouse_id,
            'product_id' => $item->product_id,
            'adjustment_item_id' => $item->id,
            'movement_type' => match ($adjustment->adjustment_type) {
                InventoryAdjustment::TYPE_INCREASE => 'inventory_adjustment_increase',
                InventoryAdjustment::TYPE_DECREASE => 'inventory_adjustment_decrease',
                default => 'inventory_count',
            },
            'detail' => $adjustment->folio.' · '.$adjustment->reason,
            'quantity_in' => $quantityIn,
            'quantity_out' => $quantityOut,
            'cost_in' => $quantityIn > 0 ? $unitCost : 0,
            'cost_out' => $quantityOut > 0 ? $unitCost : 0,
            'total_in' => round($quantityIn * $unitCost, 2),
            'total_out' => round($quantityOut * $unitCost, 2),
            'quantity_balance' => $newQuantity,
            'cost_balance' => $unitCost,
            'total_balance' => round($newQuantity * $unitCost, 2),
            'created_by' => $user->id,
            'occurred_at' => now(),
        ]);
    }

    private function validateDifference(InventoryAdjustment $adjustment, float $difference, string $productName): void
    {
        if ($difference === 0.0) {
            throw new DomainException("{$productName} no tiene diferencia de inventario.");
        }

        if ($adjustment->adjustment_type === InventoryAdjustment::TYPE_INCREASE && $difference < 0) {
            throw new DomainException("{$productName} debe aumentar en un ajuste de entrada.");
        }

        if ($adjustment->adjustment_type === InventoryAdjustment::TYPE_DECREASE && $difference > 0) {
            throw new DomainException("{$productName} debe disminuir en un ajuste de salida.");
        }
    }
}
