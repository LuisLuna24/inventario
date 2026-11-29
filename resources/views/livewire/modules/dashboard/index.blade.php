<div class="space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-medium text-indigo-600 dark:text-indigo-400">Panel operativo</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                Resumen del negocio
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-zinc-600 dark:text-zinc-400">
                Ventas, caja y accesos frecuentes del almacén asignado a tu usuario.
            </p>
        </div>

        <p class="inline-flex w-fit items-center gap-2 rounded-full bg-zinc-100 px-3 py-1.5 text-sm font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
            <flux:icon.calendar-days class="size-4" aria-hidden="true" />
            {{ now()->translatedFormat('d M Y') }}
        </p>
    </header>

    @if ($warehouseId === null)
        <section role="alert" class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100">
            <div class="flex gap-3">
                <flux:icon.exclamation-triangle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <div>
                    <h2 class="font-semibold">Almacén pendiente de asignación</h2>
                    <p class="mt-1 text-sm leading-6">Solicita que asignen un almacén a tu usuario para consultar ventas y operar la caja.</p>
                </div>
            </div>
        </section>
    @endif

    @include('livewire.modules.dashboard.components.quick-actions')
    @include('livewire.modules.dashboard.components.month-summary')
    @include('livewire.modules.dashboard.components.sales-range')
    @include('livewire.modules.dashboard.components.cash-control')
</div>
