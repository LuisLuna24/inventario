<?php

namespace App\Livewire\Modules\Transfers;

use App\Models\Inventory;
use App\Models\Transfer;
use App\Services\Inventory\TransferWorkflow;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    use RunsTransferActions;

    #[Locked]
    public int $transferId;

    public function mount(Transfer $transfer): void
    {
        $this->transferId = $transfer->id;
    }

    public function receive(): void
    {
        $this->runTransferAction('receive', $this->transferId, 'Transferencia recibida');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('transfers.view'), 403);

        $transfer = TransferWorkflow::visibleTo(auth()->user())
            ->with(['originWarehouse', 'destinationWarehouse', 'createdBy', 'items.product'])
            ->findOrFail($this->transferId);

        $movements = Inventory::query()
            ->with('createdBy:id,name')
            ->whereIn('transfer_item_id', $transfer->items->pluck('id'))
            ->orderBy('id')
            ->get();

        return view('livewire.modules.transfers.show', [
            'transfer' => $transfer,
            'sent' => $movements->firstWhere('movement_type', 'transfer_out'),
            'received' => $movements->firstWhere('movement_type', 'transfer_in'),
        ]);
    }
}
