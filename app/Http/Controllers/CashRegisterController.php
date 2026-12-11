<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashSession;

class CashRegisterController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('cash.sessions.view'), 403);

        return view('modules.cash-registers.index');
    }

    public function show(CashRegister $cashRegister)
    {
        abort_unless(auth()->user()->can('cash.sessions.view'), 403);
        abort_unless((int) $cashRegister->warehouse_id === (int) auth()->user()->warehouse_id, 404);

        return view('modules.cash-registers.show', compact('cashRegister'));
    }

    public function print(CashRegister $cashRegister, CashSession $cashSession)
    {
        abort_unless(auth()->user()->can('cash.sessions.view'), 403);
        abort_unless((int) $cashRegister->warehouse_id === (int) auth()->user()->warehouse_id
            && (int) $cashSession->cash_register_id === (int) $cashRegister->id, 404);
        abort_unless(in_array($cashSession->status, ['closed', 'pending_review', 'review_rejected'], true), 404);

        $cashSession->load(['cashCounts', 'cashMovements.createdBy', 'cashMovements.authorizedBy', 'openedBy', 'closedBy', 'responsibleUser']);

        return view('modules.cash-registers.print', compact('cashRegister', 'cashSession'));
    }
}
