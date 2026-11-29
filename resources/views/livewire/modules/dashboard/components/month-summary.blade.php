<section aria-labelledby="month-summary-heading">
    <div class="mb-3">
        <h2 id="month-summary-heading" class="text-lg font-semibold text-zinc-950 dark:text-white">Ventas del mes</h2>
        <p class="text-sm text-zinc-500 dark:text-zinc-400">Resultados de {{ now()->translatedFormat('F Y') }}.</p>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Total vendido</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-zinc-950 dark:text-white">${{ number_format($monthSummary['sales_total'], 2) }}</p>
                </div>
                <span class="grid size-10 place-items-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                    <flux:icon.banknotes class="size-5" aria-hidden="true" />
                </span>
            </div>
        </article>

        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Ventas completadas</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-zinc-950 dark:text-white">{{ number_format($monthSummary['sales_count']) }}</p>
                </div>
                <span class="grid size-10 place-items-center rounded-xl bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                    <flux:icon.receipt-percent class="size-5" aria-hidden="true" />
                </span>
            </div>
        </article>

        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Ticket promedio</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-zinc-950 dark:text-white">${{ number_format($monthSummary['average_ticket'], 2) }}</p>
                </div>
                <span class="grid size-10 place-items-center rounded-xl bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300">
                    <flux:icon.calculator class="size-5" aria-hidden="true" />
                </span>
            </div>
        </article>
    </div>
</section>
