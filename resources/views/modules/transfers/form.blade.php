<x-layouts::app :title="$transfer ? __('Editar transferencia') : __('Nueva transferencia')">
    @livewire('modules.transfers.form', ['transfer' => $transfer, 'isRequest' => $isRequest ?? false])
</x-layouts::app>
