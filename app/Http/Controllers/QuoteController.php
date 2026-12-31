<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class QuoteController extends Controller
{
    public function index(): View
    {
        $quotes = Quote::query()->with('customer:id,name')->where('warehouse_id', Auth::user()->warehouse_id)->latest('date')->paginate(20);

        return view('modules.quotes.index', compact('quotes'));
    }

    public function create(): View
    {
        return view('modules.quotes.form');
    }

    public function show(Quote $quote): View
    {
        abort_unless((int) $quote->warehouse_id === (int) Auth::user()->warehouse_id, 404);

        $quote->load([
            'customer',
            'warehouse',
            'items.product',
            'sales:id,quote_id,serie,correlative',
        ]);

        return view('modules.quotes.show', compact('quote'));
    }

    public function pdf(Quote $quote): Response
    {
        abort_unless((int) $quote->warehouse_id === (int) Auth::user()->warehouse_id, 404);

        $quote->load(['customer', 'warehouse', 'items.product']);

        return Pdf::loadView('pdf.document', ['record' => $quote])->stream("presupuesto-{$quote->folio}.pdf");
    }

    public function edit(Quote $quote): View
    {
        abort_unless((int) $quote->warehouse_id === (int) Auth::user()->warehouse_id && $quote->status === Quote::STATUS_PENDING && ! $quote->isExpired(), 404);

        return view('modules.quotes.form', compact('quote'));
    }
}
