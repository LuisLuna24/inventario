<?php

namespace App\Livewire\Modules\Transfers;

use App\Services\Inventory\TransferWorkflow;
use DomainException;
use Flux\Flux;
use Illuminate\Validation\ValidationException;

trait RunsTransferActions
{
    /** Permiso, almacén y estatus los valida TransferWorkflow. */
    private function runTransferAction(string $action, int $transferId, string $success): bool
    {
        try {
            app(TransferWorkflow::class)->{$action}($transferId, auth()->user());
        } catch (DomainException|ValidationException $exception) {
            Flux::toast(heading: 'No se pudo completar', text: $exception->getMessage(), variant: 'warning');

            return false;
        }

        Flux::toast(heading: $success, text: 'La transferencia se actualizó correctamente.', variant: 'success');

        return true;
    }
}
