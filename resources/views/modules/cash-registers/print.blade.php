<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Arqueo #{{ $cashSession->id }}</title>
    <style>
        body { font-family: sans-serif; max-width: 800px; margin: 2rem auto; color: #18181b; }
        table { border-collapse: collapse; width: 100%; margin: 1rem 0; }
        th, td { border-bottom: 1px solid #ddd; padding: .5rem; text-align: left; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="actions"><button onclick="window.print()">Imprimir arqueo</button></div>
    <h1>Arqueo de caja #{{ $cashSession->id }}</h1>
    <p>{{ $cashRegister->name }} · {{ $cashSession->business_date->format('d/m/Y') }}</p>
    <p>Abrió: {{ $cashSession->openedBy?->name }} · {{ $cashSession->opened_at->format('d/m/Y H:i') }}</p>
    <p>Responsable: {{ $cashSession->responsibleUser?->name }} · Cerró: {{ $cashSession->closedBy?->name }} · {{ $cashSession->closed_at?->format('d/m/Y H:i') }}</p>
    <p>Estado: {{ $cashSession->status }} · Revisión: {{ $cashSession->review_status ?? 'No requerida' }} · Motivo: {{ $cashSession->review_reason ?? '—' }}</p>
    <table><tbody>
        <tr><th>Fondo inicial</th><td>${{ number_format((float) $cashSession->opening_amount, 2) }}</td></tr>
        <tr><th>Ingresos aprobados</th><td>${{ number_format((float) $cashSession->cashMovements->where('approval_status', 'approved')->where('direction', 'in')->sum('amount'), 2) }}</td></tr>
        <tr><th>Salidas aprobadas</th><td>${{ number_format((float) $cashSession->cashMovements->where('approval_status', 'approved')->where('direction', 'out')->sum('amount'), 2) }}</td></tr>
        <tr><th>Esperado</th><td>${{ number_format((float) $cashSession->expected_cash, 2) }}</td></tr>
        <tr><th>Contado</th><td>${{ number_format((float) $cashSession->counted_cash, 2) }}</td></tr>
        <tr><th>Diferencia</th><td>${{ number_format((float) $cashSession->cash_difference, 2) }}</td></tr>
    </tbody></table>
    <h2>Denominaciones</h2>
    <table><thead><tr><th>Conteo</th><th>Denominación</th><th>Cantidad</th><th>Subtotal</th></tr></thead><tbody>
        @foreach ($cashSession->cashCounts as $count)
            <tr><td>{{ $count->count_type === 'opening' ? 'Apertura' : 'Cierre' }}</td><td>${{ $count->denomination }}</td><td>{{ $count->quantity }}</td><td>${{ $count->subtotal }}</td></tr>
        @endforeach
    </tbody></table>
    <p>Notas: {{ $cashSession->notes ?: 'Sin notas' }}</p>
</body>
</html>
