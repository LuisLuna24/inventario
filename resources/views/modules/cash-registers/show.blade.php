<x-layouts::app :title="isset($cashRegister) ? __('Editar caja') : __('Nueva caja')">
    @livewire('modules.cash-registers.sessions', ['cashRegister' => $cashRegister])
</x-layouts::app>
