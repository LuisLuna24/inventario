<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use App\Models\Warehouse;

beforeEach(fn () => grantModulePermissions());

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

it('saves an existing quote and only accepts whole quantities', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén de cantidades']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $category = \App\Models\Category::create(['name' => 'Cantidades', 'porcent' => 0]);
    $product = \App\Models\Product::create(['category_id' => $category->id, 'name' => 'Artículo', 'price' => 100, 'cost' => 20, 'is_active' => true, 'apply_iva' => false]);
    $quote = Quote::create(['warehouse_id' => $warehouse->id, 'voucher_type' => 'quote', 'serie' => 'PRE2026', 'correlative' => '102', 'date' => now(), 'expires_at' => now()->addDays(7), 'total' => 200, 'status' => Quote::STATUS_PENDING]);
    $quote->items()->create(['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 100, 'line_total' => 200]);

    \Livewire\Livewire::actingAs($user)->test(\App\Livewire\Modules\Quotes\Form::class, ['quote' => $quote])
        ->assertSet('lines.0.quantity', '2')
        ->set('lines.0.quantity', '1.5')
        ->call('submit')->assertHasErrors(['lines.0.quantity']);
    expect($quote->items()->sole()->quantity)->toBe('2.000');

    \Livewire\Livewire::actingAs($user)->test(\App\Livewire\Modules\Quotes\Form::class, ['quote' => $quote])
        ->call('submit')->assertHasNoErrors();
    expect($quote->items()->sole()->quantity)->toBe('2.000');
});

it('serves the quote pdf only with permission and warehouse, using stored amounts', function () {
    $warehouse = Warehouse::create(['name' => 'Almacén PDF']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $category = Category::create(['name' => 'PDF', 'porcent' => 0]);
    $product = Product::create(['category_id' => $category->id, 'name' => 'Cañería', 'price' => 100, 'cost' => 20, 'is_active' => true, 'apply_iva' => false]);
    $quote = Quote::create(['warehouse_id' => $warehouse->id, 'voucher_type' => 'quote', 'serie' => 'PRE2026', 'correlative' => '200', 'date' => now(), 'expires_at' => now()->addDays(7), 'total' => 200, 'status' => Quote::STATUS_PENDING]);
    $quote->items()->create(['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 100, 'line_total' => 200]);
    $product->update(['price' => 999]);

    $this->actingAs($user)->get(route('quotes.pdf', $quote))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($user)->get(route('quotes.index'))->assertSee(route('quotes.pdf', $quote), escape: false);

    expect(view('pdf.document', ['record' => $quote->fresh()])->render())
        ->toContain('Cañería', '$100.00', '$200.00', 'Pendiente')
        ->not->toContain('999');

    $other = User::factory()->create(['warehouse_id' => Warehouse::create(['name' => 'Otro'])->id]);
    $this->actingAs($other)->get(route('quotes.pdf', $quote))->assertNotFound();

    $user->syncPermissions([]);
    $this->actingAs($user->fresh())->get(route('quotes.pdf', $quote))->assertForbidden();
});
