<div class="flex items-center gap-2">
    @can('identities.update')
        <x-w-button label="Editar" icon="pencil" primary wire:click="edit({{ $row->id }})" />
    @endcan
    @can('identities.delete')
        <x-w-button label="Eliminar" icon="trash" negative wire:click="delete({{ $row->id }})"
            wire:confirm="¿Seguro que deseas eliminar este documento de identidad?" />
    @endcan
</div>