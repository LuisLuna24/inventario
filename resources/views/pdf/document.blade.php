@php
    // Compartida por ventas, presupuestos y compras. Solo muestra importes guardados.
    $isSale = $record instanceof \App\Models\Sale;
    $isQuote = $record instanceof \App\Models\Quote;
    $isPurchase = $record instanceof \App\Models\Purchase;
    $money = fn ($value) => '$'.number_format((float) $value, 2);

    [$title, $status] = match (true) {
        $isSale => ['Venta', $record->status === \App\Models\Sale::STATUS_CANCELLED ? 'Cancelada' : 'Completada'],
        $isQuote => ['Presupuesto', match (true) {
            $record->status === \App\Models\Quote::STATUS_CONVERTED => 'Convertido',
            $record->status === \App\Models\Quote::STATUS_CANCELLED => 'Cancelado',
            $record->isExpired() => 'Vencido',
            default => 'Pendiente',
        }],
        $isPurchase => ['Compra', $record->isDraft() ? 'Borrador' : 'Recibida'],
    };

    $details = array_filter([
        'Fecha' => $record->date->format($isSale ? 'd/m/Y H:i' : 'd/m/Y'),
        'Estado' => $status,
        'Vigencia' => $isQuote ? $record->expires_at?->format('d/m/Y') : null,
        $isPurchase ? 'Proveedor' : 'Cliente' => $isPurchase ? $record->supplier->name : ($record->customer?->name ?? 'Público en general'),
        'Almacén' => $record->warehouse->name,
        'Presupuesto' => $isSale ? $record->quote?->folio : null,
        'Orden de compra' => $isPurchase && $record->purchaseOrder ? $record->purchaseOrder->serie.'-'.$record->purchaseOrder->correlative : null,
        'Registró' => $isSale ? $record->createdBy?->name : null,
    ]);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} {{ $record->folio }}</title>
    <style>
        body { font-family: Helvetica, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 18px 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 6px; text-align: left; vertical-align: top; word-wrap: break-word; }
        .items { table-layout: fixed; }
        .lines th { border-bottom: 1px solid #374151; }
        .lines td { border-bottom: 1px solid #e5e7eb; }
        .lines tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .totals { width: 45%; margin: 10px 0 0 55%; }
        .total td { font-size: 14px; font-weight: bold; border-top: 1px solid #374151; }
        .muted { color: #6b7280; }
        .notes { white-space: pre-line; }
    </style>
</head>
<body>
    <div class="muted">{{ config('app.name') }}</div>
    <h1>{{ $title }} {{ $record->folio }}</h1>

    <table>
        @foreach ($details as $label => $value)
            <tr><td class="muted" style="width: 22%">{{ $label }}</td><td>{{ $value }}</td></tr>
        @endforeach
    </table>

    <h2>Partidas</h2>
    <table class="lines items">
        <thead>
            <tr>
                <th style="width: {{ $isPurchase ? 32 : 46 }}%">Producto</th>
                @if ($isPurchase)<th style="width: 14%">Unidad</th>@endif
                <th class="num" style="width: {{ $isPurchase ? 12 : 14 }}%">Cantidad</th>
                <th class="num" style="width: {{ $isPurchase ? 16 : 20 }}%">{{ $isPurchase ? 'Costo unitario' : 'Precio unitario' }}</th>
                @if ($isPurchase)<th class="num" style="width: 12%">IVA</th>@endif
                <th class="num" style="width: {{ $isPurchase ? 14 : 20 }}%">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($record->items as $item)
                <tr>
                    <td>{{ $isSale ? $item->product_name : $item->product->name }}</td>
                    @if ($isPurchase)
                        <td>{{ $item->unit_type === 'package' ? 'Caja'.($item->units_per_package ? ' ('.(float) $item->units_per_package.' pzas)' : '') : 'Pieza' }}</td>
                    @endif
                    <td class="num">{{ number_format((float) $item->quantity, 3) }}</td>
                    <td class="num">{{ $isPurchase ? '$'.number_format((float) $item->unit_cost, 4) : $money($item->unit_price) }}</td>
                    @if ($isPurchase)<td class="num">{{ $money($item->tax_amount) }}</td>@endif
                    <td class="num">{{ $money($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        @if ($isSale)
            <tr><td>Subtotal antes de IVA</td><td class="num">{{ $money($record->subtotal) }}</td></tr>
            <tr><td>Descuentos</td><td class="num">{{ $money($record->discount_total) }}</td></tr>
            <tr><td>IVA incluido en el precio</td><td class="num">{{ $money($record->tax_total) }}</td></tr>
        @elseif ($isPurchase)
            <tr><td>Subtotal</td><td class="num">{{ $money($record->subtotal) }}</td></tr>
            <tr><td>IVA</td><td class="num">{{ $money($record->tax_total) }}</td></tr>
        @endif
        <tr class="total"><td>Total</td><td class="num">{{ $money($record->total) }}</td></tr>
    </table>

    @if (! $isQuote && $record->payments->isNotEmpty())
        <h2>Pagos</h2>
        <table class="lines items">
            @foreach ($record->payments as $payment)
                <tr>
                    <td>
                        {{ $isSale ? ($payment->paymentMethod?->name ?? 'Método no disponible') : $payment->paid_at?->format('d/m/Y H:i').' · '.$payment->cashSession?->cashRegister?->name }}
                        @if ($payment->reference) · Ref. {{ $payment->reference }} @endif
                        @if ($isSale && $payment->cash_received !== null) · Recibido {{ $money($payment->cash_received) }} · Cambio {{ $money($payment->change_amount) }} @endif
                    </td>
                    <td class="num" style="width: 20%">{{ $money($payment->amount) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($record->observation)
        <h2>Observaciones</h2>
        <div class="notes">{{ $record->observation }}</div>
    @endif
</body>
</html>
