<?php

namespace App\Http\Controllers;

use App\Models\InventoryAdjustment;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class InventoryAdjustmentController extends Controller
{
    public function index(): View
    {
        return view('modules.inventory-adjustments.index');
    }

    public function create(): View
    {
        abort_if(Auth::user()->warehouse_id === null, 403, 'Necesitas un almacén asignado para registrar ajustes.');

        return view('modules.inventory-adjustments.form');
    }

    public function show(InventoryAdjustment $inventoryAdjustment): View
    {
        abort_unless((int) $inventoryAdjustment->warehouse_id === (int) Auth::user()->warehouse_id, 404);

        return view('modules.inventory-adjustments.show', compact('inventoryAdjustment'));
    }
}
