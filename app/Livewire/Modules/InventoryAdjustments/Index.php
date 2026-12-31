<?php

namespace App\Livewire\Modules\InventoryAdjustments;

use App\Models\InventoryAdjustment;
use App\Models\InventoryAdjustmentItem;
use App\Models\User;
use App\Services\Inventory\ApplyInventoryAdjustment;
use App\Services\Inventory\CancelInventoryAdjustment;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class Index extends Component
{
    #[On('apply-inventory-adjustment')]
    public function apply(int|string $rowId, ApplyInventoryAdjustment $service): void
    {
        abort_unless(auth()->user()?->can('inventory-adjustments.apply'), 403);
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $adjustment = InventoryAdjustment::query()
            ->where('warehouse_id', $user->warehouse_id)
            ->whereKey($rowId)
            ->firstOrFail();

        try {
            $service->handle($adjustment, $user);
            $this->dispatch('pg:eventRefresh-inventoryAdjustmentTable');
            Flux::toast(heading: 'Ajuste aplicado', text: 'El saldo y el kardex se actualizaron correctamente.', variant: 'success');
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(
                heading: 'No se pudo aplicar',
                text: $exception instanceof DomainException ? $exception->getMessage() : 'Ocurrió un error al aplicar el ajuste.',
                variant: 'warning',
            );
        }
    }

    #[On('cancel-inventory-adjustment')]
    public function cancel(int|string $rowId, CancelInventoryAdjustment $service): void
    {
        abort_unless(auth()->user()?->can('inventory-adjustments.cancel'), 403);
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $adjustment = InventoryAdjustment::query()
            ->where('warehouse_id', $user->warehouse_id)
            ->whereKey($rowId)
            ->firstOrFail();

        try {
            $service->handle($adjustment, $user);
            $this->dispatch('pg:eventRefresh-inventoryAdjustmentTable');
            Flux::toast(heading: 'Ajuste cancelado', text: 'No se realizaron movimientos de inventario.', variant: 'success');
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(
                heading: 'No se pudo cancelar',
                text: $exception instanceof DomainException ? $exception->getMessage() : 'Ocurrió un error al cancelar el ajuste.',
                variant: 'warning',
            );
        }
    }

    public function render(): View
    {
        $warehouseId = Auth::user()?->warehouse_id;
        $completed = InventoryAdjustment::query()
            ->where('warehouse_id', $warehouseId)
            ->where('status', InventoryAdjustment::STATUS_COMPLETED);
        $itemTotals = InventoryAdjustmentItem::query()
            ->whereHas('inventoryAdjustment', fn ($query) => $query
                ->where('warehouse_id', $warehouseId)
                ->where('status', InventoryAdjustment::STATUS_COMPLETED));
        $adjustedUnits = (float) (clone $itemTotals)->toBase()->sum(DB::raw('ABS(quantity_difference)'));
        $valuedImpact = (float) (clone $itemTotals)->toBase()->sum(DB::raw('ABS(quantity_difference * unit_cost)'));

        return view('livewire.modules.inventory-adjustments.index', [
            'pendingCount' => InventoryAdjustment::query()
                ->where('warehouse_id', $warehouseId)
                ->where('status', InventoryAdjustment::STATUS_PENDING)
                ->count(),
            'completedThisMonth' => (clone $completed)->whereBetween('completed_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'adjustedUnits' => $adjustedUnits,
            'valuedImpact' => $valuedImpact,
        ]);
    }
}
