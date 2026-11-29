<?php

use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;

it('renders the sale detail with payment summary labels', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén de ventas']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $sale = Sale::create([
        'warehouse_id' => $warehouse->id,
        'created_by' => $user->id,
        'voucher_type' => 'sale',
        'serie' => 'VEN2026',
        'correlative' => '200',
        'date' => '2026-11-27 14:30:00',
        'subtotal' => 100,
        'discount_total' => 0,
        'tax_total' => 16,
        'total' => 116,
        'status' => Sale::STATUS_COMPLETED,
    ]);

    $response = $this->actingAs($user)->get(route('sales.show', $sale));

    $response->assertOk()
        ->assertSee('Venta VEN2026-200')
        ->assertSee('Subtotal antes de IVA')
        ->assertSee('IVA incluido en el precio')
        ->assertSee('$116.00');
});

it('returns 404 for a sale from another warehouse', function () {
    $userWarehouse = Warehouse::create(['name' => 'Almacén del usuario']);
    $otherWarehouse = Warehouse::create(['name' => 'Almacén externo']);
    $user = User::factory()->create(['warehouse_id' => $userWarehouse->id]);
    $sale = Sale::create([
        'warehouse_id' => $otherWarehouse->id,
        'created_by' => $user->id,
        'voucher_type' => 'sale',
        'serie' => 'VEN2026',
        'correlative' => '201',
        'date' => now(),
        'subtotal' => 100,
        'discount_total' => 0,
        'tax_total' => 16,
        'total' => 116,
        'status' => Sale::STATUS_COMPLETED,
    ]);

    $response = $this->actingAs($user)->get(route('sales.show', $sale));

    $response->assertNotFound();
});
