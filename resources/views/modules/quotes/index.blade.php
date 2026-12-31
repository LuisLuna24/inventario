<x-layouts::app :title="__('Presupuestos')">
    <x-card>
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Presupuestos</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">Administra cotizaciones vigentes y
                    conviértelas en ventas cuando el cliente confirme.</p>
            </div>
            @can('quotes.create')
                <x-w-button label="Nuevo presupuesto" icon="plus" primary :href="route('quotes.create')" wire:navigate />
            @endcan
        </div>
        <livewire:tables.quote.quote-table />
    </x-card>
</x-layouts::app>
