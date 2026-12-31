<?php

namespace App\Livewire\Modules\Transfers;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class Index extends Component
{
    use RunsTransferActions;

    #[On('send-transfer')]
    public function send(int $rowId): void
    {
        $this->run('send', $rowId, 'Transferencia enviada');
    }

    #[On('receive-transfer')]
    public function receive(int $rowId): void
    {
        $this->run('receive', $rowId, 'Transferencia recibida');
    }

    #[On('delete-transfer')]
    public function delete(int $rowId): void
    {
        $this->run('delete', $rowId, 'Borrador eliminado');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('transfers.view'), 403);

        return view('livewire.modules.transfers.index');
    }

    private function run(string $action, int $transferId, string $success): void
    {
        $this->runTransferAction($action, $transferId, $success);
        // Se refresca también si falla: la fila pudo cambiar por otro usuario.
        $this->dispatch('pg:eventRefresh-transferTable');
    }
}
