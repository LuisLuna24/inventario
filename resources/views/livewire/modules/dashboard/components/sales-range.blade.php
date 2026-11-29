<section aria-labelledby="sales-range-heading" class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
    <div class="border-b border-zinc-200 p-5 dark:border-zinc-800">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 id="sales-range-heading" class="text-lg font-semibold text-zinc-950 dark:text-white">Ventas por periodo</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Compara totales y actividad diaria dentro de un rango.</p>
            </div>

            <form wire:submit="applyDateRange" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
                <x-w-input type="date" label="Desde" wire:model="dateFrom" required />
                <x-w-input type="date" label="Hasta" wire:model="dateTo" required />
                <x-w-button type="submit" label="Aplicar" primary wire:loading.attr="disabled" wire:target="applyDateRange" />
                <x-w-button type="button" label="Mes actual" flat wire:click="resetDateRange" />
            </form>
        </div>
    </div>

    <div class="grid gap-px border-b border-zinc-200 bg-zinc-200 sm:grid-cols-3 dark:border-zinc-800 dark:bg-zinc-800">
        <div class="bg-white p-5 dark:bg-zinc-900">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Total del periodo</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-zinc-950 dark:text-white">${{ number_format($rangeSummary['sales_total'], 2) }}</p>
        </div>
        <div class="bg-white p-5 dark:bg-zinc-900">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Operaciones</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-zinc-950 dark:text-white">{{ number_format($rangeSummary['sales_count']) }}</p>
        </div>
        <div class="bg-white p-5 dark:bg-zinc-900">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Ticket promedio</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-zinc-950 dark:text-white">${{ number_format($rangeSummary['average_ticket'], 2) }}</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[560px] text-left text-sm">
            <caption class="sr-only">Ventas completadas agrupadas por día</caption>
            <thead class="bg-zinc-50 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:bg-zinc-950/50 dark:text-zinc-400">
                <tr>
                    <th scope="col" class="px-5 py-3">Fecha</th>
                    <th scope="col" class="px-5 py-3 text-right">Ventas</th>
                    <th scope="col" class="px-5 py-3 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($dailySales as $day)
                    <tr wire:key="daily-sale-{{ $day->sale_date }}" class="text-zinc-700 dark:text-zinc-300">
                        <td class="px-5 py-3.5 font-medium text-zinc-950 dark:text-white">{{ \Illuminate\Support\Carbon::parse($day->sale_date)->translatedFormat('d M Y') }}</td>
                        <td class="px-5 py-3.5 text-right tabular-nums">{{ number_format($day->sales_count) }}</td>
                        <td class="px-5 py-3.5 text-right font-semibold tabular-nums">${{ number_format($day->sales_total, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-5 py-10 text-center">
                            <flux:icon.chart-bar class="mx-auto size-8 text-zinc-400" aria-hidden="true" />
                            <p class="mt-3 font-medium text-zinc-700 dark:text-zinc-300">No hay ventas completadas en este periodo</p>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Cambia las fechas o registra una nueva venta.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
