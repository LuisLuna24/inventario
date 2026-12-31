<?php

use App\Livewire\Modules\Sales\Form as SaleForm;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Sale;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Cash\CloseCashSession;
use App\Services\Cash\OpenCashSession;
use App\Services\Sales\CancelSale;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(fn () => grantModulePermissions());

function saleCashFixture(): array
{
    $warehouse = Warehouse::create(['name' => 'Venta '.fake()->unique()->word()]);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $category = Category::create(['name' => fake()->unique()->word(), 'porcent' => 0]);
    $product = Product::create(['category_id' => $category->id, 'name' => 'Artículo', 'price' => 100, 'cost' => 20, 'is_active' => true, 'apply_iva' => false]);
    StockBalance::create(['warehouse_id' => $warehouse->id, 'product_id' => $product->id, 'physical_quantity' => 10, 'reserved_quantity' => 0]);
    $cash = PaymentMethod::create(['code' => fake()->unique()->word(), 'name' => 'Efectivo', 'is_cash' => true, 'is_active' => true]);
    $card = PaymentMethod::create(['code' => fake()->unique()->word(), 'name' => 'Tarjeta', 'is_cash' => false, 'is_active' => true]);

    return [$warehouse, $user, $product, $cash, $card];
}

test('card sale succeeds without an open cash session', function () {
    [, $user, $product, , $card] = saleCashFixture();
    Livewire::actingAs($user)->test(SaleForm::class)
        ->set('lines', [['product_id' => $product->id, 'name' => $product->name, 'quantity' => '1', 'unit_price' => '100', 'apply_iva' => false]])
        ->set('payments', [['payment_method_id' => $card->id, 'amount' => '100', 'reference' => 'REF', 'cash_received' => '']])
        ->call('submit')->assertHasNoErrors();

    expect(Sale::sole()->cash_session_id)->toBeNull()
        ->and(Sale::sole()->payments()->sole()->cash_session_id)->toBeNull()
        ->and(CashMovement::count())->toBe(0);
});

test('cash sale requires an open session and mixed sale only counts cash', function () {
    [$warehouse, $user, $product, $cash, $card] = saleCashFixture();
    Livewire::actingAs($user)->test(SaleForm::class)
        ->set('lines', [['product_id' => $product->id, 'name' => $product->name, 'quantity' => '1', 'unit_price' => '100', 'apply_iva' => false]])
        ->set('payments', [['payment_method_id' => $cash->id, 'amount' => '100', 'reference' => '', 'cash_received' => '100']])
        ->call('submit')->assertHasErrors(['cashSessionId']);

    $register = CashRegister::create(['warehouse_id' => $warehouse->id, 'name' => 'Principal', 'code' => 'P1']);
    $register->assignedUsers()->attach($user->id, ['assigned_from' => now(), 'is_active' => true]);
    Permission::findOrCreate('cash.sessions.open', 'web');
    $user->givePermissionTo('cash.sessions.open');
    Permission::findOrCreate('cash.sessions.close', 'web');
    $user->givePermissionTo('cash.sessions.close');
    $session = app(OpenCashSession::class)->handle($register->id, $user, [100 => 0]);
    Livewire::actingAs($user)->test(SaleForm::class)
        ->set('lines', [['product_id' => $product->id, 'name' => $product->name, 'quantity' => '1', 'unit_price' => '100', 'apply_iva' => false]])
        ->set('payments', [
            ['payment_method_id' => $cash->id, 'amount' => '40', 'reference' => '', 'cash_received' => '40'],
            ['payment_method_id' => $card->id, 'amount' => '60', 'reference' => 'REF', 'cash_received' => ''],
        ])->call('submit')->assertHasNoErrors();

    expect(CashMovement::sole()->amount)->toBe('40.00');
    expect(Sale::sole()->payments()->whereNull('cash_session_id')->count())->toBe(1);

    app(CloseCashSession::class)->handle($session->id, $user, [20 => 2]);
    expect(fn () => app(CancelSale::class)->handle(Sale::sole(), $user))->toThrow(DomainException::class);
    expect(Sale::sole()->status)->toBe(Sale::STATUS_COMPLETED);
});

function saleQuote($warehouse, $user, $product, float $price, float $quantity = 1): Quote
{
    $quote = Quote::create(['warehouse_id' => $warehouse->id, 'created_by' => $user->id, 'voucher_type' => 'quote', 'serie' => 'PRE', 'correlative' => fake()->unique()->uuid(), 'date' => now(), 'expires_at' => now()->addDays(7), 'total' => $price * $quantity, 'status' => Quote::STATUS_PENDING]);
    $quote->items()->create(['product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => $price, 'line_total' => $price * $quantity]);

    return $quote;
}

test('sale from a quote charges the quoted price, also after re-adding the product', function () {
    [$warehouse, $user, $product, , $card] = saleCashFixture();
    $quote = saleQuote($warehouse, $user, $product, 50);

    Livewire::actingAs($user)->test(SaleForm::class, ['quote' => $quote])
        ->call('removeLine', 0)
        ->call('selectProduct', $product->id)
        ->set('payments.0.payment_method_id', $card->id)
        ->call('submit')->assertHasNoErrors();

    expect(Sale::sole()->total)->toBe('50.00');
});

test('clearing the quote empties the ticket', function () {
    [$warehouse, $user, $product] = saleCashFixture();
    $quote = saleQuote($warehouse, $user, $product, 50, 2);

    Livewire::actingAs($user)->test(SaleForm::class, ['quote' => $quote])
        ->assertSet('lines.0.quantity', '2')
        ->set('quoteId', null)
        ->assertSet('lines', []);
});

test('sale quantities must be whole numbers and a failed submit can be retried once', function () {
    [, $user, $product, , $card] = saleCashFixture();
    $form = Livewire::actingAs($user)->test(SaleForm::class)
        ->call('selectProduct', $product->id)
        ->set('payments.0.payment_method_id', $card->id)
        ->set('lines.0.quantity', '1.5')
        ->call('submit')->assertHasErrors(['lines.0.quantity'])
        ->set('lines.0.quantity', '11')
        ->call('submit')->assertHasErrors(['lines'])
        ->set('lines.0.quantity', '1')
        ->call('submit')->assertHasNoErrors();

    $form->call('submit')->assertHasErrors(['payments']);
    expect(Sale::count())->toBe(1);
});
