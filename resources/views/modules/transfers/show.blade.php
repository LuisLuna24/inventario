<x-layouts::app :title="$transfer->folio">
    @livewire('modules.transfers.show', ['transfer' => $transfer])
</x-layouts::app>
