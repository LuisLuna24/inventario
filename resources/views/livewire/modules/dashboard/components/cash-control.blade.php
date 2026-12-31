@can('cash.sessions.view')
<section aria-labelledby="cash-control-heading" class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
    <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
        <div class="max-w-xl">
            <div class="flex items-center gap-3">
                <span class="grid size-11 place-items-center rounded-xl {{ $openCashSession ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' }}">
                    @if ($openCashSession)
                        <flux:icon.lock-open class="size-5" aria-hidden="true" />
                    @else
                        <flux:icon.lock-closed class="size-5" aria-hidden="true" />
                    @endif
                </span>
                <div>
                    <h2 id="cash-control-heading" class="text-lg font-semibold text-zinc-950 dark:text-white">Control de caja</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Apertura, seguimiento y cierre del turno.</p>
                </div>
            </div>

            <div class="mt-5 max-w-sm">
                <x-w-select label="Caja" wire:model.live="cashRegisterId" option-label="name" option-value="id" :options="$cashRegisters" placeholder="Selecciona una caja" />
            </div>
        </div>

        @if ($openCashSession)
            <div class="grid w-full gap-3 sm:grid-cols-3 lg:max-w-2xl">
                <div class="rounded-xl bg-zinc-50 p-4 dark:bg-zinc-950/60">
                    <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Fondo inicial</p>
                    <p class="mt-1 font-bold tabular-nums text-zinc-950 dark:text-white">${{ number_format($openCashSession->opening_amount, 2) }}</p>
                </div>
                <div class="rounded-xl bg-zinc-50 p-4 dark:bg-zinc-950/60">
                    <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Efectivo esperado</p>
                    <p class="mt-1 font-bold tabular-nums text-zinc-950 dark:text-white">${{ number_format($expectedCash, 2) }}</p>
                </div>
                <div class="rounded-xl bg-emerald-50 p-4 dark:bg-emerald-950/40">
                    <p class="text-xs font-medium uppercase tracking-wide text-emerald-700 dark:text-emerald-300">Estado</p>
                    <p class="mt-1 font-bold text-emerald-800 dark:text-emerald-200">Abierta desde {{ $openCashSession->opened_at->format('H:i') }}</p>
                </div>
            </div>
        @else
            <div class="w-full rounded-xl border border-dashed border-zinc-300 p-4 lg:max-w-md dark:border-zinc-700">
                <p class="font-medium text-zinc-800 dark:text-zinc-200">No hay una sesión abierta en esta caja.</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Para recibir efectivo o registrar movimientos, abre un turno en el módulo de cajas.</p>
            </div>
        @endif
    </div>

    <div class="mt-5 flex flex-wrap justify-end gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800">
        <x-w-button label="Ver cajas" icon="list-bullet" flat :href="route('cash-registers.index')" wire:navigate />
        <p class="text-sm text-zinc-500">Abre y cierra turnos desde el detalle de la caja.</p>
    </div>

</section>
@endcan
