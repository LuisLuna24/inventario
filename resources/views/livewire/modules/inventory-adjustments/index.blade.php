<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-950 dark:text-white">Ajustes de inventario</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">Corrige diferencias físicas con autorización y
                trazabilidad en el kardex.</p>
        </div>
        <div class="flex gap-2">
            @can('inventory-adjustments.types.manage')
                <x-w-button label="Tipos de ajuste" :href="route('inventory-adjustment-types.index')" wire:navigate />
            @endcan
            @can('inventory-adjustments.create')
                <x-w-button label="Nuevo ajuste" icon="plus" primary :href="route('inventory-adjustments.create')"
                    wire:navigate />
            @endcan
        </div>
    </div>

    <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div
            class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 dark:border-amber-900/70 dark:bg-amber-950/25">
            <dt class="text-xs font-semibold uppercase tracking-wide text-amber-800 dark:text-amber-300">Pendientes</dt>
            <dd class="mt-2 text-2xl font-bold tabular-nums text-slate-950 dark:text-white">
                {{ number_format($pendingCount) }}</dd>
        </div>
        <div
            class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-900/70 dark:bg-emerald-950/25">
            <dt class="text-xs font-semibold uppercase tracking-wide text-emerald-800 dark:text-emerald-300">Aplicados
                este mes</dt>
            <dd class="mt-2 text-2xl font-bold tabular-nums text-slate-950 dark:text-white">
                {{ number_format($completedThisMonth) }}</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/70">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">Unidades
                ajustadas</dt>
            <dd class="mt-2 text-2xl font-bold tabular-nums text-slate-950 dark:text-white">
                {{ number_format($adjustedUnits, 3) }}</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/70">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">Impacto valuado
            </dt>
            <dd class="mt-2 text-2xl font-bold tabular-nums text-slate-950 dark:text-white">
                ${{ number_format($valuedImpact, 2) }}</dd>
        </div>
    </dl>

    <livewire:tables.inventory-adjustment.inventory-adjustment-table />
</div>