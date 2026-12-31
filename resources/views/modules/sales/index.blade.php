<x-layouts::app :title="__('Ventas')">
    <x-card>
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Ventas</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">Consulta ventas, pagos y movimientos de
                    inventario registrados en tu almacén.</p>
            </div>
            @can('sales.create')
                <x-w-button label="Nueva venta" icon="plus" primary :href="route('sales.create')" wire:navigate />
            @endcan
        </div>
        <livewire:tables.sale.sale-table />
    </x-card>
</x-layouts::app>
