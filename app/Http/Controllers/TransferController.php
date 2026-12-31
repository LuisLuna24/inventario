<?php

namespace App\Http\Controllers;

use App\Models\Transfer;
use App\Services\Inventory\TransferWorkflow;
use App\States\Transfer\Requested;
use App\States\Transfer\Saved;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransferController extends Controller
{
    public function index(): View
    {
        $this->requireWarehouse();

        return view('modules.transfers.index');
    }

    public function create(Request $request): View
    {
        $this->requireWarehouse();

        return view('modules.transfers.form', ['transfer' => null, 'isRequest' => $request->boolean('request')]);
    }

    public function edit(Transfer $transfer): View|RedirectResponse
    {
        $this->requireWarehouse();
        $this->requireVisible($transfer);

        if (! $this->isEditable($transfer)) {
            return redirect()->route('transfers.show', $transfer);
        }

        return view('modules.transfers.form', compact('transfer'));
    }

    public function show(Transfer $transfer): View|RedirectResponse
    {
        $this->requireWarehouse();
        $this->requireVisible($transfer);

        // Para el origen, un borrador o una solicitud pendiente se abre en el formulario.
        if ($this->isEditable($transfer) && Auth::user()->can('transfers.update')) {
            return redirect()->route('transfers.edit', $transfer);
        }

        return view('modules.transfers.show', compact('transfer'));
    }

    private function isEditable(Transfer $transfer): bool
    {
        return $transfer->status->equals(Saved::class, Requested::class)
            && (int) $transfer->origin_warehouse_id === (int) Auth::user()->warehouse_id;
    }

    private function requireWarehouse(): void
    {
        abort_if(Auth::user()->warehouse_id === null, 403, 'Necesitas un almacén asignado para usar las transferencias.');
    }

    private function requireVisible(Transfer $transfer): void
    {
        abort_unless(TransferWorkflow::visibleTo(Auth::user())->whereKey($transfer->id)->exists(), 404);
    }
}
