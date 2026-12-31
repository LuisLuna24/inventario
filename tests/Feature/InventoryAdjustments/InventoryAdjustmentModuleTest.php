<?php

use App\Livewire\Modules\InventoryAdjustments\Form as InventoryAdjustmentForm;
use App\Livewire\Modules\InventoryAdjustments\Index as InventoryAdjustmentIndex;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\InventoryAdjustment;
use App\Models\InventoryAdjustmentType;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\ApplyInventoryAdjustment;
use Livewire\Livewire;

beforeEach(fn () => grantModulePermissions());

function adjustmentProduct(array $attributes = []): Product
{
    $category = Category::create(['name' => 'Ajustes '.fake()->unique()->word(), 'porcent' => 0]);

    return Product::create(array_merge([
        'category_id' => $category->id,
        'name' => 'Producto '.fake()->unique()->word(),
        'price' => 30,
        'cost' => 10,
        'cost_iva' => 11.60,
        'apply_iva' => true,
        'min_stock' => 1,
        'porcent' => 0,
        'is_active' => true,
    ], $attributes));
}

/** @return array{0: InventoryAdjustment, 1: User, 2: Product, 3: StockBalance} */
function pendingAdjustment(string $type, float $before, float $after, float $reserved = 0): array
{
    $warehouse = Warehouse::create(['name' => 'Almacén '.fake()->unique()->word()]);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $product = adjustmentProduct();
    $balance = StockBalance::create([
        'warehouse_id' => $warehouse->id,
        'product_id' => $product->id,
        'physical_quantity' => $before,
        'reserved_quantity' => $reserved,
    ]);
    $adjustment = InventoryAdjustment::create([
        'warehouse_id' => $warehouse->id,
        'adjustment_type' => $type,
        'reason' => 'Diferencia confirmada en conteo físico',
        'status' => InventoryAdjustment::STATUS_PENDING,
        'created_by' => $user->id,
    ]);
    $adjustment->items()->create([
        'product_id' => $product->id,
        'quantity_before' => $before,
        'quantity_after' => $after,
        'quantity_difference' => round($after - $before, 3),
        'unit_cost' => $product->cost,
    ]);

    return [$adjustment, $user, $product, $balance];
}

test('the form stores a pending adjustment without changing inventory', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén de captura']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $product = adjustmentProduct(['name' => 'Producto de captura']);
    $balance = StockBalance::create([
        'warehouse_id' => $warehouse->id,
        'product_id' => $product->id,
        'physical_quantity' => 8,
        'reserved_quantity' => 2,
    ]);

    Livewire::actingAs($user)
        ->test(InventoryAdjustmentForm::class)
        ->set('adjustmentType', InventoryAdjustment::TYPE_COUNT)
        ->set('reason', 'Conteo físico del cierre mensual')
        ->set('lines', [[
            'product_id' => $product->id,
            'name' => $product->name,
            'quantity_before' => '8',
            'quantity_after' => '10',
            'unit_cost' => '10',
        ]])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('inventory-adjustments.index'));

    $adjustment = InventoryAdjustment::firstOrFail();

    expect($adjustment->status)->toBe(InventoryAdjustment::STATUS_PENDING)
        ->and($adjustment->items)->toHaveCount(1)
        ->and($adjustment->items->first()->quantity_before)->toBe('8.000')
        ->and($adjustment->items->first()->quantity_after)->toBe('10.000')
        ->and($balance->refresh()->physical_quantity)->toBe('8.000')
        ->and(Inventory::count())->toBe(0);
});

test('the form offers each movement direction its own adjustment types', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén de dirección']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);

    // Direction changes and suggested quantities live in Alpine; the server only exposes the options.
    Livewire::actingAs($user)
        ->test(InventoryAdjustmentForm::class)
        ->assertViewHas('typeOptionsByDirection', function (array $options): bool {
            $names = fn (string $direction): array => array_column($options[$direction] ?? [], 'name');

            return in_array('Entrada por corrección', $names('entry'), true)
                && ! in_array('Salida por merma o pérdida', $names('entry'), true)
                && in_array('Salida por merma o pérdida', $names('exit'), true);
        });
});

test('a failed save keeps the lines so the user can fix the reason', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén de errores']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $product = adjustmentProduct();
    StockBalance::create(['warehouse_id' => $warehouse->id, 'product_id' => $product->id, 'physical_quantity' => 8, 'reserved_quantity' => 0]);

    Livewire::actingAs($user)
        ->test(InventoryAdjustmentForm::class)
        ->set('lines', [['product_id' => $product->id, 'name' => $product->name, 'quantity_before' => '8', 'quantity_after' => '10', 'unit_cost' => '10']])
        ->call('save')
        ->assertHasErrors(['reason'])
        ->assertCount('lines', 1)
        ->set('reason', 'Conteo físico del cierre mensual')
        ->call('save')
        ->assertHasNoErrors();
});

test('a configured type appears for its movement and creates the configured kardex entry', function () {
    InventoryAdjustmentType::create([
        'code' => 'donation_in', 'direction' => 'entry', 'name' => 'Entrada por donación',
        'movement_type' => 'inventory_donation', 'is_active' => true, 'sort_order' => 20,
    ]);
    $warehouse = Warehouse::create(['name' => 'Almacén donaciones']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $product = adjustmentProduct();
    StockBalance::create(['warehouse_id' => $warehouse->id, 'product_id' => $product->id, 'physical_quantity' => 5, 'reserved_quantity' => 0]);

    Livewire::actingAs($user)->test(InventoryAdjustmentForm::class)
        ->assertViewHas('typeOptionsByDirection', fn (array $options): bool => in_array('Entrada por donación', array_column($options['entry'] ?? [], 'name'), true))
        ->set('direction', 'entry')
        ->set('adjustmentType', 'donation_in')->set('reason', 'Donación recibida para inventario')
        ->set('lines', [['product_id' => $product->id, 'name' => $product->name, 'quantity_before' => '5', 'quantity_after' => '6', 'unit_cost' => '10']])
        ->call('save')->assertHasNoErrors();

    $adjustment = InventoryAdjustment::firstOrFail();
    app(ApplyInventoryAdjustment::class)->handle($adjustment, $user);
    expect($adjustment->refresh()->typeLabel())->toBe('Entrada por donación')
        ->and(Inventory::firstOrFail()->movement_type)->toBe('inventory_donation');
});

test('the form rejects a type inconsistent with the selected movement', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén de validación']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);

    Livewire::actingAs($user)
        ->test(InventoryAdjustmentForm::class)
        ->set('direction', 'entry')
        ->set('adjustmentType', InventoryAdjustment::TYPE_DECREASE)
        ->call('save')
        ->assertHasErrors(['adjustmentType']);

    expect(InventoryAdjustment::count())->toBe(0);
});

test('authorizing an increase updates the physical balance and creates a valued kardex movement', function () {
    [$adjustment, $user, $product, $balance] = pendingAdjustment(InventoryAdjustment::TYPE_INCREASE, 5, 8, 2);

    app(ApplyInventoryAdjustment::class)->handle($adjustment, $user);

    $movement = Inventory::where('adjustment_item_id', $adjustment->items->first()->id)->firstOrFail();

    expect($balance->refresh()->physical_quantity)->toBe('8.000')
        ->and($balance->reserved_quantity)->toBe('2.000')
        ->and($movement->movement_type)->toBe('inventory_adjustment_increase')
        ->and($movement->quantity_in)->toBe('3.000')
        ->and($movement->quantity_out)->toBe('0.000')
        ->and($movement->quantity_balance)->toBe('8.000')
        ->and($movement->cost_balance)->toBe('10.0000')
        ->and($movement->total_in)->toBe('30.00')
        ->and($movement->total_balance)->toBe('80.00')
        ->and($adjustment->refresh()->status)->toBe(InventoryAdjustment::STATUS_COMPLETED)
        ->and($adjustment->authorized_by)->toBe($user->id)
        ->and($product->refresh()->cost)->toBe('10.0000');
});

test('authorizing a decrease records an outgoing movement and preserves reserved stock', function () {
    [$adjustment, $user, , $balance] = pendingAdjustment(InventoryAdjustment::TYPE_DECREASE, 10, 7, 4);

    app(ApplyInventoryAdjustment::class)->handle($adjustment, $user);

    $movement = Inventory::firstOrFail();

    expect($balance->refresh()->physical_quantity)->toBe('7.000')
        ->and($balance->reserved_quantity)->toBe('4.000')
        ->and($movement->quantity_in)->toBe('0.000')
        ->and($movement->quantity_out)->toBe('3.000')
        ->and($movement->total_out)->toBe('30.00');
});

test('an adjustment cannot reduce physical stock below reserved stock', function () {
    [$adjustment, $user, , $balance] = pendingAdjustment(InventoryAdjustment::TYPE_DECREASE, 10, 3, 4);

    expect(fn () => app(ApplyInventoryAdjustment::class)->handle($adjustment, $user))
        ->toThrow(DomainException::class, 'cantidad reservada');

    expect($balance->refresh()->physical_quantity)->toBe('10.000')
        ->and($adjustment->refresh()->status)->toBe(InventoryAdjustment::STATUS_PENDING)
        ->and(Inventory::count())->toBe(0);
});

test('an adjustment is rejected when stock changed after capture', function () {
    [$adjustment, $user, , $balance] = pendingAdjustment(InventoryAdjustment::TYPE_COUNT, 10, 12);
    $balance->update(['physical_quantity' => 11]);

    expect(fn () => app(ApplyInventoryAdjustment::class)->handle($adjustment, $user))
        ->toThrow(DomainException::class, 'cambió desde que se capturó');

    expect($balance->refresh()->physical_quantity)->toBe('11.000')
        ->and($adjustment->refresh()->status)->toBe(InventoryAdjustment::STATUS_PENDING)
        ->and(Inventory::count())->toBe(0);
});

test('authorizing the same adjustment twice does not duplicate stock or movements', function () {
    [$adjustment, $user, , $balance] = pendingAdjustment(InventoryAdjustment::TYPE_INCREASE, 5, 8);
    $service = app(ApplyInventoryAdjustment::class);

    $service->handle($adjustment, $user);
    $service->handle($adjustment->refresh(), $user);

    expect($balance->refresh()->physical_quantity)->toBe('8.000')
        ->and(Inventory::count())->toBe(1);
});

test('a pending adjustment can be cancelled without inventory movements', function () {
    [$adjustment, $user, , $balance] = pendingAdjustment(InventoryAdjustment::TYPE_COUNT, 5, 6);

    Livewire::actingAs($user)
        ->test(InventoryAdjustmentIndex::class)
        ->call('cancel', $adjustment->id)
        ->assertHasNoErrors();

    expect($adjustment->refresh()->status)->toBe(InventoryAdjustment::STATUS_CANCELLED)
        ->and($balance->refresh()->physical_quantity)->toBe('5.000')
        ->and(Inventory::count())->toBe(0);
});

test('users cannot view or apply adjustments from another warehouse', function () {
    [$adjustment, , , $balance] = pendingAdjustment(InventoryAdjustment::TYPE_INCREASE, 5, 6);
    $otherWarehouse = Warehouse::create(['name' => 'Otro almacén']);
    $otherUser = User::factory()->create(['warehouse_id' => $otherWarehouse->id]);

    $this->actingAs($otherUser)
        ->get(route('inventory-adjustments.show', $adjustment))
        ->assertNotFound();

    expect(fn () => app(ApplyInventoryAdjustment::class)->handle($adjustment, $otherUser))
        ->toThrow(DomainException::class, 'no pertenece a tu almacén');

    expect($balance->refresh()->physical_quantity)->toBe('5.000')
        ->and(Inventory::count())->toBe(0);
});

test('authenticated warehouse users can open the list and create form', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén de interfaz']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);

    $this->actingAs($user)
        ->get(route('inventory-adjustments.index'))
        ->assertOk()
        ->assertSee('Nuevo ajuste');

    $this->actingAs($user)
        ->get(route('inventory-adjustments.create'))
        ->assertOk()
        ->assertSee('Guardar como pendiente')
        ->assertSee('Aún no agregas productos');
});
