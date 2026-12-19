<div class="flex items-center gap-2">
    <x-w-button label="Ver" icon="eye" flat white interaction:solid :href="route('cash-registers.show', $row)" />
    @can('cash.registers.manage')
        <x-w-button label="Eliminar" icon="trash" negative wire:click="delete({{ $row->id }})"
            wire:confirm="¿Seguro que deseas eliminar esta caja?" />
    @endcan
</div>