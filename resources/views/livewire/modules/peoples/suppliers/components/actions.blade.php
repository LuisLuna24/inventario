<div class="flex items-center gap-2">
    @can('suppliers.update')
        <x-w-button label="Editar" icon="pencil" primary :href="route('suppliers.edit', $row)" wire:navigate />
    @endcan
    @can('suppliers.delete')
        <x-w-button label="Eliminar" icon="trash" negative wire:click="delete({{ $row->id }})"
            wire:confirm="¿Seguro que deseas eliminar este proveedor?" />
    @endcan
</div>