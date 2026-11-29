<?php

use App\Models\Quote;
use App\Models\User;
use App\Models\Warehouse;

it('renders the quote detail with its exact expiration and status', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén de presupuestos']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $quote = Quote::create([
        'warehouse_id' => $warehouse->id,
        'voucher_type' => 'quote',
        'serie' => 'PRE2026',
        'correlative' => '100',
        'date' => '2026-11-20 10:00:00',
        'expires_at' => '2026-11-27 10:00:00',
        'total' => 1250,
        'status' => Quote::STATUS_PENDING,
    ]);

    $response = $this->actingAs($user)->get(route('quotes.show', $quote));

    $response->assertOk()
        ->assertSee('Presupuesto PRE2026-100')
        ->assertSee('27/11/2026')
        ->assertSee('$1,250.00');
});

it('returns 404 for a quote from another warehouse', function () {
    $userWarehouse = Warehouse::create(['name' => 'Almacén del usuario']);
    $otherWarehouse = Warehouse::create(['name' => 'Almacén externo']);
    $user = User::factory()->create(['warehouse_id' => $userWarehouse->id]);
    $quote = Quote::create([
        'warehouse_id' => $otherWarehouse->id,
        'voucher_type' => 'quote',
        'serie' => 'PRE2026',
        'correlative' => '101',
        'date' => now(),
        'expires_at' => now()->addDays(7),
        'total' => 100,
        'status' => Quote::STATUS_PENDING,
    ]);

    $response = $this->actingAs($user)->get(route('quotes.show', $quote));

    $response->assertNotFound();
});
