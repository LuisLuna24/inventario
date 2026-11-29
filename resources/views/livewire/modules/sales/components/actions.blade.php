<div class="flex flex-wrap items-center justify-end gap-2">
    <x-w-button label="Ver" icon="eye" xs flat class="min-h-10" :href="route('sales.show', $row)" wire:navigate />
    @if ($row->status === \App\Models\Sale::STATUS_COMPLETED)
        <form class="inline-flex" method="POST" action="{{ route('sales.cancel', $row) }}" onsubmit="return confirm('¿Cancelar esta venta y revertir sus movimientos de inventario y caja?')">
            @csrf
            <x-w-button type="submit" label="Cancelar" icon="x-mark" xs negative class="min-h-10" />
        </form>
    @endif
</div>
