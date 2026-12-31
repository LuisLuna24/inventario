<?php

use App\Livewire\Tables\Category\CategoryTable;
use App\Livewire\Tables\Product\ProductTable;
use App\Livewire\Tables\Purchase\PurchaseTable;
use App\Livewire\Tables\Quote\QuoteTable;
use App\Livewire\Tables\Sale\SaleTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Quote;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Livewire\Livewire;

beforeEach(fn () => grantModulePermissions());

// Se insertan en desorden para que ni el orden por id (asc o desc) pase la prueba.
const DOCUMENT_DATES = ['MEDIA' => '2026-06-15', 'NUEVA' => '2026-11-20', 'VIEJA' => '2026-01-10'];

it('lists sales, quotes and purchases with the most recent date first', function (string $table) {
    $warehouse = Warehouse::create(['name' => 'Orden']);
    $user = User::factory()->create(['warehouse_id' => $warehouse->id]);
    $supplier = Supplier::create(['name' => 'Proveedor']);

    foreach (DOCUMENT_DATES as $serie => $date) {
        $base = ['warehouse_id' => $warehouse->id, 'serie' => $serie, 'correlative' => '1', 'date' => $date, 'total' => 1];

        match ($table) {
            SaleTable::class => Sale::create($base + ['created_by' => $user->id, 'voucher_type' => 'sale', 'subtotal' => 1, 'discount_total' => 0, 'tax_total' => 0, 'status' => Sale::STATUS_COMPLETED]),
            QuoteTable::class => Quote::create($base + ['voucher_type' => 'quote', 'status' => Quote::STATUS_PENDING]),
            PurchaseTable::class => Purchase::create($base + ['supplier_id' => $supplier->id, 'voucher_type' => 'purchase', 'subtotal' => 1, 'tax_total' => 0, 'status' => Purchase::STATUS_DRAFT]),
        };
    }

    Livewire::actingAs($user)->test($table)->assertSeeInOrder(['NUEVA-1', 'MEDIA-1', 'VIEJA-1']);
})->with([SaleTable::class, QuoteTable::class, PurchaseTable::class]);

it('lists products and catalogs with the last created first and still sorts by header', function () {
    $user = User::factory()->create();
    $category = Category::create(['name' => 'Categoria antigua', 'porcent' => 0]);
    Category::create(['name' => 'Categoria reciente', 'porcent' => 0]);
    foreach (['Articulo antiguo' => 10, 'Articulo reciente' => 20] as $name => $price) {
        Product::create(['category_id' => $category->id, 'name' => $name, 'price' => $price, 'cost' => 1, 'is_active' => true, 'apply_iva' => false]);
    }

    Livewire::actingAs($user)->test(CategoryTable::class)->assertSeeInOrder(['Categoria reciente', 'Categoria antigua']);
    Livewire::actingAs($user)->test(ProductTable::class)
        ->assertSeeInOrder(['Articulo reciente', 'Articulo antiguo'])
        ->call('sortBy', 'price_formatted')
        ->assertSeeInOrder(['Articulo antiguo', 'Articulo reciente']);
});
