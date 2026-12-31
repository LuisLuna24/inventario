<div>
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">Compras</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Administra borradores y entradas confirmadas de inventario.</p>
        </div>
        @can('purchases.create')
            <x-w-button label="Nueva compra" icon="plus" primary :href="route('purchases.create')" wire:navigate />
        @endcan
    </div>

    <livewire:tables.purchase.purchase-table />

</div>
