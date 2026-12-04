<?php

namespace App\Services\Inventory;

use App\Models\InventoryAdjustment;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CancelInventoryAdjustment
{
    public function handle(InventoryAdjustment $adjustment, User $user): InventoryAdjustment
    {
        return DB::transaction(function () use ($adjustment, $user): InventoryAdjustment {
            $lockedAdjustment = InventoryAdjustment::query()
                ->lockForUpdate()
                ->whereKey($adjustment->getKey())
                ->firstOrFail();

            if ((int) $lockedAdjustment->warehouse_id !== (int) $user->warehouse_id) {
                throw new DomainException('El ajuste no pertenece a tu almacén.');
            }

            if (! $lockedAdjustment->canBeCancelled()) {
                throw new DomainException('Solo los ajustes pendientes pueden cancelarse.');
            }

            $lockedAdjustment->update(['status' => InventoryAdjustment::STATUS_CANCELLED]);

            return $lockedAdjustment->refresh();
        }, 3);
    }
}
