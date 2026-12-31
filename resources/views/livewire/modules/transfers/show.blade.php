@php
    $rejected = $transfer->status->equals(\App\States\Transfer\Rejected::class);
    $showSent = ! $transfer->status->equals(\App\States\Transfer\Requested::class, \App\States\Transfer\Rejected::class);
    $pending = $rejected ? 'No aplica' : 'Pendiente';
@endphp

<div>
    <x-card>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-2xl">Transferencia {{ $transfer->folio }}</h1>
                    @include('livewire.modules.transfers.components.status')
                </div>
                <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">{{ $transfer->date->format('d/m/Y H:i') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-w-button label="Volver" icon="arrow-left" flat :href="route('transfers.index')" wire:navigate />
                @if ($transfer->status->canTransitionTo(\App\States\Transfer\Received::class, auth()->user()))
                        <x-w-button label="Marcar como recibido" icon="check" positive spinner="receive" wire:click="receive"
                            wire:loading.attr="disabled" wire:confirm="¿Marcar como recibida? Se sumará el stock a tu almacén." />
                @endif
            </div>
        </div>

        <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                'Origen' => $transfer->originWarehouse->name,
                'Destino' => $transfer->destinationWarehouse->name,
                'Envió' => $sent ? $sent->createdBy->name.' · '.$sent->occurred_at->format('d/m/Y H:i') : $pending,
                'Recibió' => $received ? $received->createdBy->name.' · '.$received->occurred_at->format('d/m/Y H:i') : $pending,
            ] as $term => $value)
                <div>
                    <dt class="text-xs font-medium text-slate-600 dark:text-zinc-400">{{ $term }}</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-950 dark:text-white">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($rejected)
            <h2 class="mt-6 text-base font-semibold text-slate-950 dark:text-white">Motivo del rechazo</h2>
            <p class="mt-1 max-w-3xl whitespace-pre-line text-sm text-slate-600 dark:text-zinc-400">{{ $transfer->rejection_reason }}</p>
        @endif

        @if ($transfer->observation)
            <h2 class="mt-6 text-base font-semibold text-slate-950 dark:text-white">Notas</h2>
            <p class="mt-1 max-w-3xl whitespace-pre-line text-sm text-slate-600 dark:text-zinc-400">{{ $transfer->observation }}</p>
        @endif

        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 dark:border-zinc-700">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-zinc-700">
                <thead class="bg-slate-50 text-slate-600 dark:bg-zinc-800 dark:text-zinc-400">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold">Producto</th>
                        @if ($transfer->is_request)<th scope="col" class="px-4 py-3 text-right text-xs font-semibold">Solicitado</th>@endif
                        @if ($showSent)<th scope="col" class="px-4 py-3 text-right text-xs font-semibold">{{ $transfer->is_request ? 'A enviar / enviado' : 'Cantidad' }}</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-zinc-700">
                    @foreach ($transfer->items as $item)
                        <tr wire:key="item-{{ $item->id }}">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-950 dark:text-white">{{ $item->product->name }}</p>
                                <p class="font-mono text-xs text-slate-500 dark:text-zinc-400">{{ $item->product->sku ?: ($item->product->barcode ?: '#'.$item->product->id) }}</p>
                            </td>
                            @if ($transfer->is_request)<td class="px-4 py-3 text-right tabular-nums text-slate-600 dark:text-zinc-400">{{ number_format((float) $item->requested_quantity, 3) }}</td>@endif
                            @if ($showSent)<td class="px-4 py-3 text-right font-semibold tabular-nums text-slate-950 dark:text-white">{{ number_format((float) $item->quantity, 3) }}</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
</div>
