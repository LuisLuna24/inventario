@php
    $isOrigin = (int) $row->origin_warehouse_id === (int) auth()->user()->warehouse_id;
@endphp
<div class="flex flex-wrap items-center justify-end gap-1 max-sm:w-24 sm:gap-2">
    @if ($row->status->equals(\App\States\Transfer\Saved::class) && $isOrigin)
        @can('transfers.update')
            <x-w-button aria-label="Editar {{ $row->folio }}" class="min-h-11 min-w-11" icon="pencil-square" flat :href="route('transfers.edit', $row)" wire:navigate>
                <span class="hidden sm:inline">Editar</span>
            </x-w-button>
        @endcan
        @if ($row->status->canTransitionTo(\App\States\Transfer\Sent::class, auth()->user()))
            <x-w-button aria-label="Enviar {{ $row->folio }}" class="min-h-11 min-w-11" icon="paper-airplane" primary wire:click="send({{ $row->id }})"
                wire:loading.attr="disabled"
                wire:confirm="¿Enviar {{ $row->folio }}? Se descontará el stock del origen y ya no podrás editarla.">
                <span class="hidden sm:inline">Enviar</span>
            </x-w-button>
        @endif
        @if (! $row->is_request && auth()->user()->can('transfers.delete'))
            <x-w-button aria-label="Eliminar {{ $row->folio }}" class="min-h-11 min-w-11" icon="trash" flat negative wire:click="delete({{ $row->id }})"
                wire:loading.attr="disabled" wire:confirm="¿Eliminar el borrador {{ $row->folio }}?">
                <span class="hidden sm:inline">Eliminar</span>
            </x-w-button>
        @endif
    @elseif ($row->status->canTransitionTo(\App\States\Transfer\Rejected::class, auth()->user()))
        <x-w-button aria-label="Responder {{ $row->folio }}" class="min-h-11 min-w-11" icon="chat-bubble-left-right" primary :href="route('transfers.edit', $row)" wire:navigate>
            <span class="hidden sm:inline">Responder</span>
        </x-w-button>
    @else
        <x-w-button aria-label="Ver {{ $row->folio }}" class="min-h-11 min-w-11" icon="eye" flat :href="route('transfers.show', $row)" wire:navigate>
                <span class="hidden sm:inline">Ver</span>
            </x-w-button>
        @if ($row->status->canTransitionTo(\App\States\Transfer\Received::class, auth()->user()))
                <x-w-button aria-label="Recibir {{ $row->folio }}" class="min-h-11 min-w-11" icon="check" positive wire:click="receive({{ $row->id }})"
                    wire:loading.attr="disabled"
                    wire:confirm="¿Marcar {{ $row->folio }} como recibida? Se sumará el stock a tu almacén.">
                <span class="hidden sm:inline">Recibir</span>
            </x-w-button>
        @endif
    @endif
</div>
