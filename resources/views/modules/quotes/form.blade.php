<x-layouts::app :title="isset($quote) ? __('Editar presupuesto') : __('Nuevo presupuesto')">
    @livewire('modules.quotes.form', ['quote' => $quote ?? null])
</x-layouts::app>
