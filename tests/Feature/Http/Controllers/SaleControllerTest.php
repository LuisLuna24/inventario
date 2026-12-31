<?php

use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Product;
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
        ->assertSee(route('sales.pdf', $sale), escape: false)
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

it('serves the sale pdf only with permission and warehouse, using stored amounts', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén PDF']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $category = Category::create(['name' => 'PDF', 'porcent' => 0]);
    $product = Product::create(['category_id' => $category->id, 'name' => 'Nombre actual', 'price' => 999, 'cost' => 20, 'is_active' => true, 'apply_iva' => true]);
    $sale = Sale::create(['warehouse_id' => $warehouse->id, 'created_by' => $user->id, 'voucher_type' => 'sale', 'serie' => 'VEN2026', 'correlative' => '300', 'date' => now(), 'subtotal' => 100, 'discount_total' => 0, 'tax_total' => 16, 'total' => 116, 'status' => Sale::STATUS_COMPLETED]);
    $sale->items()->create(['product_id' => $product->id, 'product_name' => 'Nombre vendido', 'quantity' => 1, 'unit_price' => 116, 'unit_cost' => 77.77, 'discount_total' => 0, 'tax_total' => 16, 'line_total' => 116, 'cost_total' => 77.77]);
    $method = PaymentMethod::create(['code' => 'PDF', 'name' => 'Transferencia PDF']);
    $sale->payments()->create(['payment_method_id' => $method->id, 'payment_kind' => 'sale', 'amount' => 116, 'received_at' => now(), 'received_by' => $user->id, 'reference' => 'TRX-9']);

    $this->actingAs($user)->get(route('sales.pdf', $sale))->assertOk()->assertHeader('content-type', 'application/pdf');

    expect(view('pdf.document', ['record' => $sale->fresh()])->render())
        ->toContain('Nombre vendido', '$116.00', 'Público en general', 'Completada', 'Transferencia PDF', 'TRX-9')
        ->not->toContain('999', '77.77', 'Nombre actual');

    $other = User::factory()->create(['warehouse_id' => Warehouse::create(['name' => 'Otro'])->id]);
    $this->actingAs($other)->get(route('sales.pdf', $sale))->assertNotFound();

    $user->syncPermissions([]);
    $this->actingAs($user->fresh())->get(route('sales.pdf', $sale))->assertForbidden();
});
