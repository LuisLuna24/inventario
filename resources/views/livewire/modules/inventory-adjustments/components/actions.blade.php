<div class="flex flex-wrap items-center justify-end gap-2">
    <x-w-button label="Ver" icon="eye" flat white interaction:solid :href="route('inventory-adjustments.show', $row)"
        wire:navigate />
    @if ($row->isPending())
        @can('inventory-adjustments.apply')
            <x-w-button label="Aplicar" icon="check" primary wire:click="apply({{ $row->id }})"
                wire:confirm="¿Autorizar y aplicar este ajuste? Se actualizarán el saldo físico y el kardex." />
        @endcan
        @can('inventory-adjustments.cancel')
            <x-w-button label="Cancelar" icon="x-mark" negative wire:click="cancel({{ $row->id }})"
                wire:confirm="¿Cancelar este ajuste pendiente? No se modificará el inventario." />
        @endcan
    @endif
</div>