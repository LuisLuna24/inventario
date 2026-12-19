<div class="flex flex-wrap items-center justify-end gap-2">
    <x-w-button label="Ver" icon="eye" flat white interaction:solid :href="route('quotes.show', $row)" wire:navigate />
    @if ($row->status === \App\Models\Quote::STATUS_PENDING && !$row->isExpired())
        <x-w-button label="Editar" icon="pencil" primary class="min-h-10" :href="route('quotes.edit', $row)"
            wire:navigate />
        <x-w-button label="Convertir" icon="arrow-right" positive class="min-h-10" :href="route('sales.create', $row)"
            wire:navigate />
    @endif
</div>