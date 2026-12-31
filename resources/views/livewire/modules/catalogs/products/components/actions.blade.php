<div class="flex items-center gap-2">
    <x-w-button label="Stock" icon="archive-box" secondary
        wire:click="$dispatch('show-product-stock', { rowId: {{ $row->id }} })" />
    @can('products.update')
        <x-w-button label="Editar" icon="pencil" primary :href="route('products.edit', $row)" wire:navigate />
    @endcan
    @can('products.delete')
        <x-w-button label="Eliminar" icon="trash" negative wire:click="delete({{ $row->id }})"
            wire:confirm="¿Seguro que deseas eliminar este producto?" />
    @endcan
</div>