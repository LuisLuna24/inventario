<?php

use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Exceptions;

beforeEach(fn () => grantModulePermissions());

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
        ->assertSee('$116.00')
        ->assertSee('Sí, cancelar venta')
        ->assertSee('cancel-sale-'.$sale->id)
        ->assertSee('x-on:open-wireui-modal:cancel-sale-'.$sale->id.'.window', escape: false)
        ->assertSee('form="cancel-sale-form-'.$sale->id.'"', escape: false)
        ->assertSee(route('sales.cancel', $sale), escape: false)
        ->assertDontSee('return confirm', escape: false);

    expect($sale->refresh()->status)->toBe(Sale::STATUS_COMPLETED);
});

it('renders a WireUI cancellation modal for sales in the list', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén con listado de ventas']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $sale = Sale::create([
        'warehouse_id' => $warehouse->id,
        'created_by' => $user->id,
        'voucher_type' => 'sale',
        'serie' => 'VEN2026',
        'correlative' => '204',
        'date' => now(),
        'subtotal' => 100,
        'discount_total' => 0,
        'tax_total' => 16,
        'total' => 116,
        'status' => Sale::STATUS_COMPLETED,
    ]);

    $response = $this->actingAs($user)->get(route('sales.index'));

    $response->assertOk()
        ->assertSee('Sí, cancelar venta')
        ->assertSee('cancel-sale-'.$sale->id)
        ->assertSee('x-on:open-wireui-modal:cancel-sale-'.$sale->id.'.window', escape: false)
        ->assertSee('form="cancel-sale-form-'.$sale->id.'"', escape: false)
        ->assertSee(route('sales.cancel', $sale), escape: false)
        ->assertDontSee('return confirm', escape: false);

    expect($sale->refresh()->status)->toBe(Sale::STATUS_COMPLETED);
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

it('cancels a sale and flashes a success toast', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén para cancelación']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $sale = Sale::create([
        'warehouse_id' => $warehouse->id,
        'created_by' => $user->id,
        'voucher_type' => 'sale',
        'serie' => 'VEN2026',
        'correlative' => '202',
        'date' => now(),
        'subtotal' => 100,
        'discount_total' => 0,
        'tax_total' => 16,
        'total' => 116,
        'status' => Sale::STATUS_COMPLETED,
    ]);

    $response = $this->actingAs($user)->post(route('sales.cancel', $sale));

    $response->assertRedirect(route('sales.index'))
        ->assertSessionHas('toast', [
            'heading' => 'Venta cancelada',
            'text' => 'Se revirtió el inventario y se registraron las salidas de caja.',
            'variant' => 'success',
        ]);

    expect($sale->refresh()->status)->toBe(Sale::STATUS_CANCELLED);
});

it('keeps a cancelled sale unchanged and flashes the domain error', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén con venta cancelada']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $sale = Sale::create([
        'warehouse_id' => $warehouse->id,
        'created_by' => $user->id,
        'voucher_type' => 'sale',
        'serie' => 'VEN2026',
        'correlative' => '203',
        'date' => now(),
        'subtotal' => 100,
        'discount_total' => 0,
        'tax_total' => 16,
        'total' => 116,
        'status' => Sale::STATUS_CANCELLED,
    ]);
    Exceptions::fake();

    $response = $this->actingAs($user)->post(route('sales.cancel', $sale));

    $response->assertRedirect(route('sales.index'))
        ->assertSessionHas('toast', [
            'heading' => 'No se pudo cancelar',
            'text' => 'Solo se pueden cancelar ventas completadas.',
            'variant' => 'warning',
        ]);

    expect($sale->refresh()->status)->toBe(Sale::STATUS_CANCELLED);
    Exceptions::assertReported(DomainException::class);
});
