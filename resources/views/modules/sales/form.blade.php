<x-layouts::app :title="__('Nueva venta')">
    @livewire('modules.sales.form', ['quote' => $quote ?? null])
</x-layouts::app>
