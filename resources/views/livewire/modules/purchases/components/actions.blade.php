<div class="flex flex-wrap items-center justify-end gap-2">
    <x-w-button label="Ver" icon="eye" flat white interaction:solid :href="route('purchases.show', $row)"
        wire:navigate />
    <x-w-button label="PDF" icon="document-arrow-down" outline secondary :href="route('purchases.pdf', $row)"
        target="_blank" />
    @if ($row->isDraft())
        @can('purchases.update')
            <x-w-button label="Editar" icon="pencil" primary :href="route('purchases.edit', $row)" wire:navigate />
        @endcan
        @can('purchases.confirm')
            <x-w-button label="Confirmar" icon="check" positive wire:click="confirm({{ $row->id }})"
                wire:confirm="¿Confirmar la compra y dar entrada al inventario? Esta acción no se puede revertir." />
        @endcan
    @endif
</div>