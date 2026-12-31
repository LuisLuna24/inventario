<x-layouts::app :title="__('Presupuesto :folio', ['folio' => $quote->folio])">
    <x-card>
        @php
            $status = match (true) {
                $quote->status === \App\Models\Quote::STATUS_CONVERTED => ['Convertido', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'],
                $quote->status === \App\Models\Quote::STATUS_CANCELLED => ['Cancelado', 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300'],
                $quote->isExpired() => ['Vencido', 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300'],
                default => ['Pendiente', 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300'],
            };
        @endphp

        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-2xl">
                        Presupuesto {{ $quote->folio }}
                    </h1>
                    <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $status[1] }}">
                        {{ $status[0] }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">
                    Emitido el {{ $quote->date->format('d/m/Y') }} · vence el {{ $quote->expires_at?->format('d/m/Y') ?? 'Sin vencimiento' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-w-button label="Volver" icon="arrow-left" flat :href="route('quotes.index')" wire:navigate />
                @if ($quote->status === \App\Models\Quote::STATUS_PENDING && ! $quote->isExpired())
                    @can('quotes.update')
                        <x-w-button label="Editar" icon="pencil" primary :href="route('quotes.edit', $quote)" wire:navigate />
                    @endcan
                    @can('sales.create')
                        <x-w-button label="Convertir en venta" icon="arrow-right" positive :href="route('sales.create', $quote)" wire:navigate />
                    @endcan
                @endif
            </div>
        </div>

        <dl class="mt-6 grid overflow-hidden rounded-xl border border-slate-200 bg-slate-200 sm:grid-cols-3 dark:border-zinc-700 dark:bg-zinc-700">
            <div class="bg-slate-50 p-4 dark:bg-zinc-800">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Cliente</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">{{ $quote->customer?->name ?? 'Público en general' }}</dd>
            </div>
            <div class="bg-slate-50 p-4 dark:bg-zinc-800">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Almacén</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">{{ $quote->warehouse->name }}</dd>
            </div>
            <div class="bg-slate-50 p-4 dark:bg-zinc-800">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Venta relacionada</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">
                    @if ($quote->sales->isNotEmpty())
                        <a class="text-emerald-700 underline decoration-emerald-300 underline-offset-4 hover:text-emerald-800 dark:text-emerald-400" href="{{ route('sales.show', $quote->sales->first()) }}" wire:navigate>
                            {{ $quote->sales->first()->folio }}
                        </a>
                    @else
                        Sin venta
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
                    @foreach ($quote->items as $item)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-950 dark:text-white">{{ $item->product->name }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700 dark:text-zinc-300">{{ number_format((float) $item->quantity, 3) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700 dark:text-zinc-300">${{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-slate-950 dark:text-white">${{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 ml-auto max-w-sm border-t border-slate-200 pt-4 dark:border-zinc-700">
            <div class="flex items-center justify-between text-lg font-bold text-slate-950 dark:text-white">
                <span>Total</span>
                <span class="text-2xl tabular-nums">${{ number_format((float) $quote->total, 2) }}</span>
            </div>
        </div>

        @if ($quote->observation)
            <section class="mt-6 border-t border-slate-200 pt-5 dark:border-zinc-700">
                <h2 class="text-base font-semibold text-slate-950 dark:text-white">Observaciones</h2>
                <p class="mt-2 max-w-3xl whitespace-pre-line text-sm text-slate-600 dark:text-zinc-400">{{ $quote->observation }}</p>
            </section>
        @endif
    </x-card>
</x-layouts::app>
