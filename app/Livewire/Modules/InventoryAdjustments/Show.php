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
use Livewire\Component;
use Throwable;

class Show extends Component
{
    public InventoryAdjustment $inventoryAdjustment;

    public function mount(InventoryAdjustment $inventoryAdjustment): void
    {
        abort_unless((int) $inventoryAdjustment->warehouse_id === (int) Auth::user()?->warehouse_id, 404);
        $this->inventoryAdjustment = $inventoryAdjustment;
    }

    public function apply(ApplyInventoryAdjustment $service): void
    {
        abort_unless(auth()->user()?->can('inventory-adjustments.apply'), 403);
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $service->handle($this->inventoryAdjustment, $user);
            $this->inventoryAdjustment->refresh();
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

    public function cancel(CancelInventoryAdjustment $service): void
    {
        abort_unless(auth()->user()?->can('inventory-adjustments.cancel'), 403);
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $service->handle($this->inventoryAdjustment, $user);
            Flux::toast(heading: 'Ajuste cancelado', text: 'No se realizaron movimientos de inventario.', variant: 'success');
            $this->redirectRoute('inventory-adjustments.index', navigate: true);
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
        $this->inventoryAdjustment->load([
            'warehouse',
            'createdBy',
            'authorizedBy',
            'items.product',
            'items.inventory',
        ]);

        return view('livewire.modules.inventory-adjustments.show', [
            'totalDifference' => (float) $this->inventoryAdjustment->items->sum('quantity_difference'),
            'valuedImpact' => (float) $this->inventoryAdjustment->items->sum(
                fn (InventoryAdjustmentItem $item): float => abs((float) $item->quantity_difference * (float) $item->unit_cost),
            ),
        ]);
    }
}
