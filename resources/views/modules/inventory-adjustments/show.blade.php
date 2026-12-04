<x-layouts::app :title="__('Ajuste :folio', ['folio' => $inventoryAdjustment->folio])">
    @livewire('modules.inventory-adjustments.show', ['inventoryAdjustment' => $inventoryAdjustment])
</x-layouts::app>
