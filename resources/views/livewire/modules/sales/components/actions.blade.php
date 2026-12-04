<div class="flex flex-wrap items-center justify-end gap-2">
    <x-w-button label="Ver" icon="eye" xs flat class="min-h-10" :href="route('sales.show', $row)" wire:navigate />
    @if ($row->status === \App\Models\Sale::STATUS_COMPLETED)
        <form id="cancel-sale-form-{{ $row->id }}" class="inline-flex" method="POST" action="{{ route('sales.cancel', $row) }}">
            @csrf
            <x-w-button
                type="button"
                label="Cancelar"
                icon="x-mark"
                xs
                negative
                class="min-h-10"
                x-on:click="$openModal('cancel-sale-{{ $row->id }}')"
            />
        </form>

        <x-w-modal-card title="Cancelar venta" name="cancel-sale-{{ $row->id }}" max-width="md">
            <div class="space-y-3">
                <p class="text-sm leading-6 text-zinc-700 dark:text-zinc-300">
                    ¿Confirmas que deseas cancelar la venta <strong>{{ $row->folio }}</strong>?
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
                    form="cancel-sale-form-{{ $row->id }}"
                />
            </x-slot>
        </x-w-modal-card>
    @endif
</div>
