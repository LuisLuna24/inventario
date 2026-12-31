<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-950 dark:text-white">Transferencias</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">Envíos y solicitudes de productos entre almacenes.</p>
        </div>
        @can('transfers.create')
            <div class="flex flex-wrap gap-2">
                <x-w-button label="Solicitar productos" icon="inbox-arrow-down" secondary :href="route('transfers.create', ['request' => 1])" wire:navigate />
                <x-w-button label="Nueva transferencia" icon="plus" primary :href="route('transfers.create')" wire:navigate />
            </div>
        @endcan
    </div>

    {{-- PowerGrid no oculta la celda responsiva de la fila de filtros y los desplaza una columna. --}}
    <style>
        .transfers-table table:has(th[x-show="hasHiddenElements"][style*="display: none"]) [data-pg-inline-filters] > td:first-child {
            display: none;
        }
    </style>
    <div class="transfers-table">
        <livewire:tables.transfer.transfer-table />
    </div>
</div>
