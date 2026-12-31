<div class="flex flex-wrap items-center justify-end gap-2">
    <x-w-button label="Ver" icon="eye" flat white interaction:solid :href="route('quotes.show', $row)" wire:navigate />
    <x-w-button label="PDF" icon="document-arrow-down" outline secondary :href="route('quotes.pdf', $row)"
        target="_blank" />
    @if ($row->status === \App\Models\Quote::STATUS_PENDING && !$row->isExpired())
        @can('quotes.update')
            <x-w-button label="Editar" icon="pencil" primary class="min-h-10" :href="route('quotes.edit', $row)"
                wire:navigate />
        @endcan
        @can('sales.create')
            <x-w-button label="Convertir" icon="arrow-right" positive class="min-h-10" :href="route('sales.create', $row)"
                wire:navigate />
        @endcan
    @endif
</div>