<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

class PurchaseController extends Controller
{
    public function index(): View
    {
        return view('modules.purchases.index');
    }

    public function create(): View
    {
        return view('modules.purchases.form');
    }

    public function edit(Purchase $purchase): View
    {
        abort_unless($purchase->isDraft(), 409, 'La compra confirmada no puede editarse.');

        return view('modules.purchases.form', compact('purchase'));
    }

    public function pdf(Purchase $purchase): Response
    {
        $purchase->load(['supplier', 'warehouse', 'purchaseOrder', 'items.product', 'payments.cashSession.cashRegister']);

        return Pdf::loadView('pdf.document', ['record' => $purchase])->stream("compra-{$purchase->folio}.pdf");
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load([
            'supplier',
            'warehouse',
            'purchaseOrder',
            'items.product',
            'payments.cashSession.cashRegister',
            'confirmedBy',
        ]);

        return view('modules.purchases.show', compact('purchase'));
    }
}
