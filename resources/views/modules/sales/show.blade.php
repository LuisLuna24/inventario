<x-layouts::app :title="__('Venta :folio', ['folio' => $sale->folio])">
    <x-card>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-2xl">
                        Venta {{ $sale->folio }}
                    </h1>
                    <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $sale->status === \App\Models\Sale::STATUS_CANCELLED ? 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' }}">
                        {{ $sale->status === \App\Models\Sale::STATUS_CANCELLED ? 'Cancelada' : 'Completada' }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">
                    {{ $sale->date->format('d/m/Y H:i') }} · {{ $sale->customer?->name ?? 'Público en general' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-w-button label="Volver" icon="arrow-left" flat :href="route('sales.index')" wire:navigate />
                @if ($sale->status === \App\Models\Sale::STATUS_COMPLETED && auth()->user()->can('sales.cancel'))
                    <form id="cancel-sale-form-{{ $sale->id }}" method="POST" action="{{ route('sales.cancel', $sale) }}">
                        @csrf
                        <x-w-button
                            type="button"
                            label="Cancelar venta"
                            icon="x-mark"
                            negative
                            x-on:click="$openModal('cancel-sale-{{ $sale->id }}')"
                        />
                    </form>
                @endif
            </div>
        </div>

        @if ($sale->status === \App\Models\Sale::STATUS_COMPLETED && auth()->user()->can('sales.cancel'))
            <x-w-modal-card title="Cancelar venta" name="cancel-sale-{{ $sale->id }}" max-width="md">
                <div class="space-y-3">
                    <p class="text-sm leading-6 text-zinc-700 dark:text-zinc-300">
                        ¿Confirmas que deseas cancelar la venta <strong>{{ $sale->folio }}</strong>?
                    </p>
                    <p class="rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                        Esta acción revertirá sus movimientos de inventario y registrará las salidas de caja correspondientes.
                    </p>
                </div>

                <x-slot name="footer" class="flex justify-end gap-3">
                    <x-w-button type="button" label="Regresar" flat x-on:click="close" />
                    <x-w-button
                        type="submit"
                        label="Sí, cancelar venta"
                        icon="x-mark"
                        negative
                        form="cancel-sale-form-{{ $sale->id }}"
                    />
                </x-slot>
            </x-w-modal-card>
        @endif

        <dl class="mt-6 grid overflow-hidden rounded-xl border border-slate-200 bg-slate-200 sm:grid-cols-2 lg:grid-cols-4 dark:border-zinc-700 dark:bg-zinc-700">
            <div class="bg-slate-50 p-4 dark:bg-zinc-800">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Almacén</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">{{ $sale->warehouse->name }}</dd>
            </div>
            <div class="bg-slate-50 p-4 dark:bg-zinc-800">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Caja</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">{{ $sale->cashSession?->cashRegister?->name ?? 'Sin caja' }}</dd>
            </div>
            <div class="bg-slate-50 p-4 dark:bg-zinc-800">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Registró</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">{{ $sale->createdBy?->name ?? 'Usuario no disponible' }}</dd>
            </div>
            <div class="bg-slate-50 p-4 dark:bg-zinc-800">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Presupuesto</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">
                    @if ($sale->quote)
                        <a class="text-emerald-700 underline decoration-emerald-300 underline-offset-4 hover:text-emerald-800 dark:text-emerald-400" href="{{ route('quotes.show', $sale->quote) }}" wire:navigate>{{ $sale->quote->folio }}</a>
                    @else
                        Venta directa
                    @endif
                </dd>
            </div>
        </dl>

        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 dark:border-zinc-700">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-zinc-700">
                <thead class="bg-slate-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">Producto</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">Cantidad</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">Precio unitario</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @foreach ($sale->items as $item)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-950 dark:text-white">{{ $item->product_name }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700 dark:text-zinc-300">{{ number_format((float) $item->quantity, 3) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700 dark:text-zinc-300">${{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-slate-950 dark:text-white">${{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]">
            <section>
                <h2 class="text-base font-semibold text-slate-950 dark:text-white">Pagos</h2>
                <div class="mt-3 divide-y divide-slate-200 border-y border-slate-200 dark:divide-zinc-700 dark:border-zinc-700">
                    @forelse ($sale->payments as $payment)
                        <div class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div>
                                <p class="font-medium text-slate-950 dark:text-white">{{ $payment->paymentMethod?->name ?? 'Método no disponible' }}</p>
                                @if ($payment->reference)<p class="mt-0.5 text-xs text-slate-600 dark:text-zinc-400">Referencia: {{ $payment->reference }}</p>@endif
                            </div>
                            <span class="font-semibold tabular-nums text-slate-950 dark:text-white">${{ number_format((float) $payment->amount, 2) }}</span>
                        </div>
                    @empty
                        <p class="py-3 text-sm text-slate-600 dark:text-zinc-400">No hay pagos registrados.</p>
                    @endforelse
                </div>
            </section>

            <dl class="space-y-2 border-t border-slate-200 pt-4 text-sm dark:border-zinc-700">
                <div class="flex justify-between text-slate-600 dark:text-zinc-400"><dt>Subtotal antes de IVA</dt><dd class="font-medium tabular-nums text-slate-900 dark:text-zinc-200">${{ number_format((float) $sale->subtotal, 2) }}</dd></div>
                <div class="flex justify-between text-slate-600 dark:text-zinc-400"><dt>IVA incluido en el precio</dt><dd class="font-medium tabular-nums text-slate-900 dark:text-zinc-200">${{ number_format((float) $sale->tax_total, 2) }}</dd></div>
                <div class="flex justify-between border-t border-slate-200 pt-3 text-lg font-bold text-slate-950 dark:border-zinc-700 dark:text-white"><dt>Total</dt><dd class="text-2xl tabular-nums">${{ number_format((float) $sale->total, 2) }}</dd></div>
            </dl>
        </div>

        @if ($sale->observation)
            <section class="mt-6 border-t border-slate-200 pt-5 dark:border-zinc-700">
                <h2 class="text-base font-semibold text-slate-950 dark:text-white">Observaciones</h2>
                <p class="mt-2 max-w-3xl whitespace-pre-line text-sm text-slate-600 dark:text-zinc-400">{{ $sale->observation }}</p>
            </section>
        @endif
    </x-card>
</x-layouts::app>
