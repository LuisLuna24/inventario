<div class="flex flex-wrap items-center justify-end gap-2">
    <x-w-button label="Ver" icon="eye" xs flat class="min-h-10" :href="route('inventory-adjustments.show', $row)" wire:navigate />
    @if ($row->isPending())
        <x-w-button
            label="Aplicar"
            icon="check"
            xs
            positive
            class="min-h-10"
            wire:click="apply({{ $row->id }})"
            wire:confirm="¿Autorizar y aplicar este ajuste? Se actualizarán el saldo físico y el kardex."
        />
        <x-w-button
            label="Cancelar"
            icon="x-mark"
            xs
            negative
            class="min-h-10"
            wire:click="cancel({{ $row->id }})"
            wire:confirm="¿Cancelar este ajuste pendiente? No se modificará el inventario."
        />
    @endif
</div>
