<x-card>
    @php
        $statusClasses = match ($inventoryAdjustment->status) {
            \App\Models\InventoryAdjustment::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300',
            \App\Models\InventoryAdjustment::STATUS_CANCELLED => 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300',
            default => 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
        };
    @endphp

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-2xl">Ajuste
                    {{ $inventoryAdjustment->folio }}</h1>
                <span
                    class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">{{ $inventoryAdjustment->statusLabel() }}</span>
            </div>
            <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">Registrado el
                {{ $inventoryAdjustment->created_at?->format('d/m/Y H:i') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-w-button label="Volver" icon="arrow-left" flat :href="route('inventory-adjustments.index')"
                wire:navigate />
            @if ($inventoryAdjustment->isPending())
                @can('inventory-adjustments.apply')
                    <x-w-button label="Autorizar y aplicar" icon="check" positive wire:click="apply"
                        wire:loading.attr="disabled"
                        wire:confirm="¿Autorizar y aplicar este ajuste? Se actualizarán el saldo físico y el kardex." />
                @endcan
                @can('inventory-adjustments.cancel')
                    <x-w-button label="Cancelar" icon="x-mark" negative wire:click="cancel" wire:loading.attr="disabled"
                        wire:confirm="¿Cancelar este ajuste pendiente? No se modificará el inventario." />
                @endcan
            @endif
        </div>
    </div>

    <dl
        class="mt-6 grid overflow-hidden rounded-xl border border-slate-200 bg-slate-200 sm:grid-cols-2 xl:grid-cols-4 dark:border-zinc-700 dark:bg-zinc-700">
        <div class="bg-slate-50 p-4 dark:bg-zinc-800">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Almacén</dt>
            <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">
                {{ $inventoryAdjustment->warehouse->name }}</dd>
        </div>
        <div class="bg-slate-50 p-4 dark:bg-zinc-800">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Tipo</dt>
            <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">
                {{ $inventoryAdjustment->typeLabel() }}</dd>
        </div>
        <div class="bg-slate-50 p-4 dark:bg-zinc-800">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Registró</dt>
            <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">
                {{ $inventoryAdjustment->createdBy->name }}</dd>
        </div>
        <div class="bg-slate-50 p-4 dark:bg-zinc-800">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-600 dark:text-zinc-400">Autorizó</dt>
            <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">
                {{ $inventoryAdjustment->authorizedBy?->name ?? 'Pendiente' }}</dd>
        </div>
    </dl>

    <section class="mt-6">
        <h2 class="text-base font-semibold text-slate-950 dark:text-white">Motivo</h2>
        <p class="mt-2 max-w-3xl whitespace-pre-line text-sm leading-6 text-slate-600 dark:text-zinc-400">
            {{ $inventoryAdjustment->reason }}</p>
    </section>

    <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 dark:border-zinc-700">
        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-zinc-700">
            <thead class="bg-slate-50 dark:bg-zinc-800">
                <tr>
                    <th
                        class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">
                        Producto</th>
                    <th
                        class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">
                        Antes</th>
                    <th
                        class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">
                        Después</th>
                    <th
                        class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">
                        Diferencia</th>
                    <th
                        class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">
                        Costo</th>
                    <th
                        class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-zinc-400">
                        Kardex</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @foreach ($inventoryAdjustment->items as $item)
                @php($difference = (float) $item->quantity_difference)
                <tr>
                    <td class="px-4 py-3">
                        <p class="font-medium text-slate-950 dark:text-white">{{ $item->product->name }}</p>
                        <p class="mt-0.5 font-mono text-xs text-slate-500 dark:text-zinc-400">
                            {{ $item->product->sku ?: ($item->product->barcode ?: '#' . $item->product->id) }}</p>
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums text-slate-700 dark:text-zinc-300">
                        {{ number_format((float) $item->quantity_before, 3) }}</td>
                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-slate-950 dark:text-white">
                        {{ number_format((float) $item->quantity_after, 3) }}</td>
                    <td
                        class="px-4 py-3 text-right font-semibold tabular-nums {{ $difference > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                        {{ $difference > 0 ? '+' : '' }}{{ number_format($difference, 3) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-slate-700 dark:text-zinc-300">
                        ${{ number_format((float) $item->unit_cost, 4) }}</td>
                    <td class="px-4 py-3 text-slate-600 dark:text-zinc-400">
                        {{ $item->inventory ? '#' . $item->inventory->id : 'Pendiente' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6 ml-auto max-w-sm space-y-2 border-t border-slate-200 pt-4 text-sm dark:border-zinc-700">
        <div class="flex justify-between text-slate-600 dark:text-zinc-400"><span>Diferencia neta</span><strong
                class="tabular-nums text-slate-950 dark:text-white">{{ $totalDifference > 0 ? '+' : '' }}{{ number_format($totalDifference, 3) }}</strong>
        </div>
        <div class="flex justify-between text-lg font-bold text-slate-950 dark:text-white"><span>Impacto
                valuado</span><span class="tabular-nums">${{ number_format($valuedImpact, 2) }}</span></div>
    </div>

    <section class="mt-6 border-t border-slate-200 pt-5 dark:border-zinc-700">
        <h2 class="text-base font-semibold text-slate-950 dark:text-white">Historial</h2>
        <ol class="mt-3 space-y-3 text-sm">
            <li class="flex gap-3"><span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-slate-400"></span>
                <div>
                    <p class="font-medium text-slate-950 dark:text-white">Ajuste registrado</p>
                    <p class="text-slate-500 dark:text-zinc-400">
                        {{ $inventoryAdjustment->created_at?->format('d/m/Y H:i') }} ·
                        {{ $inventoryAdjustment->createdBy->name }}</p>
                </div>
            </li>
            @if ($inventoryAdjustment->authorized_at)
                <li class="flex gap-3"><span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-600"></span>
                    <div>
                        <p class="font-medium text-slate-950 dark:text-white">Autorizado y aplicado</p>
                        <p class="text-slate-500 dark:text-zinc-400">
                            {{ $inventoryAdjustment->authorized_at->format('d/m/Y H:i') }} ·
                            {{ $inventoryAdjustment->authorizedBy?->name }}</p>
                    </div>
                </li>
            @elseif ($inventoryAdjustment->status === \App\Models\InventoryAdjustment::STATUS_CANCELLED)
                <li class="flex gap-3"><span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-rose-600"></span>
                    <div>
                        <p class="font-medium text-slate-950 dark:text-white">Ajuste cancelado</p>
                        <p class="text-slate-500 dark:text-zinc-400">Sin movimientos de inventario.</p>
                    </div>
                </li>
            @else
                <li class="flex gap-3"><span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-amber-500"></span>
                    <div>
                        <p class="font-medium text-slate-950 dark:text-white">Pendiente de autorización</p>
                        <p class="text-slate-500 dark:text-zinc-400">Las existencias aún no han cambiado.</p>
                    </div>
                </li>
            @endif
        </ol>
    </section>
</x-card>