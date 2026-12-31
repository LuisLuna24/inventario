<div class="flex items-center gap-2">
    @can('customers.update')
        <x-w-button label="Editar" icon="pencil" primary :href="route('customers.edit', $row)" wire:navigate />
    @endcan
    @can('customers.delete')
        <x-w-button label="Eliminar" icon="trash" negative wire:click="delete({{ $row->id }})"
            wire:confirm="¿Seguro que deseas eliminar este cliente?" />
    @endcan
</div>
