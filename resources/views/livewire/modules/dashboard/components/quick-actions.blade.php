@canany(['sales.create', 'purchases.create', 'quotes.create'])
<section aria-labelledby="quick-actions-heading">
    <div class="mb-3 flex items-center justify-between gap-3">
        <div>
            <h2 id="quick-actions-heading" class="text-lg font-semibold text-zinc-950 dark:text-white">Acciones rápidas</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Inicia una operación sin salir del flujo de trabajo.</p>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        @can('sales.create')
        <a href="{{ route('sales.create') }}" wire:navigate class="group flex min-h-24 items-center gap-4 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-indigo-950 transition-colors hover:border-indigo-300 hover:bg-indigo-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 dark:border-indigo-900 dark:bg-indigo-950/50 dark:text-indigo-100 dark:hover:bg-indigo-950">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-indigo-600 text-white shadow-sm dark:bg-indigo-500">
                <flux:icon.shopping-bag class="size-5" aria-hidden="true" />
            </span>
            <span>
                <span class="block font-semibold">Nueva venta</span>
                <span class="mt-0.5 block text-sm text-indigo-700 dark:text-indigo-300">Registrar cobro y salida</span>
            </span>
        </a>
        @endcan

        @can('purchases.create')
        <a href="{{ route('purchases.create') }}" wire:navigate class="group flex min-h-24 items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-4 text-zinc-950 transition-colors hover:border-zinc-300 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:hover:bg-zinc-800">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                <flux:icon.shopping-cart class="size-5" aria-hidden="true" />
            </span>
            <span>
                <span class="block font-semibold">Nueva compra</span>
                <span class="mt-0.5 block text-sm text-zinc-500 dark:text-zinc-400">Ingresar mercancía</span>
            </span>
        </a>
        @endcan

        @can('quotes.create')
        <a href="{{ route('quotes.create') }}" wire:navigate class="group flex min-h-24 items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-4 text-zinc-950 transition-colors hover:border-zinc-300 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-white dark:hover:bg-zinc-800">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                <flux:icon.document-text class="size-5" aria-hidden="true" />
            </span>
            <span>
                <span class="block font-semibold">Nuevo presupuesto</span>
                <span class="mt-0.5 block text-sm text-zinc-500 dark:text-zinc-400">Preparar una cotización</span>
            </span>
        </a>
        @endcan
    </div>
</section>
@endcanany
