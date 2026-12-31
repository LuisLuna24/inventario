<div class="flex items-center gap-2">
    @can('employees.update')
        @if (auth()->user()->hasRole('Administrador') || !$row->hasRole('Administrador'))
            <x-w-button label="Editar" icon="pencil" primary wire:click="edit({{ $row->id }})" />
        @endif
    @endcan
</div>