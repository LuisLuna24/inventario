<div class="flex items-center gap-2">
    @if ($row->name !== 'Administrador' && (auth()->user()->hasRole('Administrador') || !auth()->user()->hasRole($row->name)))
        @can('roles.update')
            <x-w-button label="Editar" icon="pencil" primary wire:click="edit({{ $row->id }})" />
        @endcan
        @can('roles.delete')
            <x-w-button label="Eliminar" icon="trash" negative wire:click="delete({{ $row->id }})"
                wire:confirm="¿Seguro que deseas eliminar este rol?" />
        @endcan
    @endif
</div>