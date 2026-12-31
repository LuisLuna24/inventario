<?php

use App\Livewire\Components\ProductSearch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ProductSearchService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    grantModulePermissions();
    $this->warehouse = Warehouse::create(['name' => 'Central']);
    $this->category = Category::create(['name' => 'Frenos']);
    $this->user = User::factory()->create(['warehouse_id' => $this->warehouse->id]);
});

function searchProduct(array $attributes = [], ?float $stock = null): Product
{
    $product = Product::create($attributes + ['category_id' => test()->category->id, 'name' => 'Balata', 'price' => 100, 'cost' => 40, 'is_active' => true]);

    if ($stock !== null) {
        StockBalance::create(['warehouse_id' => test()->warehouse->id, 'product_id' => $product->id, 'physical_quantity' => $stock, 'reserved_quantity' => 0]);
    }

    return $product;
}

function searchIds(string $term, array $filters = []): array
{
    return app(ProductSearchService::class)->search($term, $filters + ['warehouse_id' => test()->warehouse->id])->pluck('id')->all();
}

test('barcode matches exactly, keeping leading zeros', function () {
    $zeros = searchProduct(['barcode' => '000123']);
    searchProduct(['barcode' => '123']);

    expect(searchIds('000123'))->toBe([$zeros->id])
        ->and(searchIds('00012'))->toBe([])
        ->and(app(ProductSearchService::class)->findByCode('000123')->pluck('id')->all())->toBe([$zeros->id]);
});

test('sku returns the exact match before partial ones and escapes wildcards', function () {
    $longer = searchProduct(['sku' => 'BAF-040FX']);
    $exact = searchProduct(['sku' => 'BAF-040F']);

    expect(searchIds('BAF-040F'))->toBe([$exact->id, $longer->id])
        ->and(searchIds('BAF-0'))->toHaveCount(2)
        ->and(searchIds('%%'))->toBe([])
        ->and(searchIds('B'))->toBe([]);
});

test('filters are applied in the database', function () {
    $other = Category::create(['name' => 'Motor']);
    $stocked = searchProduct(['sku' => 'F-1'], stock: 5);
    $empty = searchProduct(['sku' => 'F-2'], stock: 0);
    $inactive = searchProduct(['sku' => 'F-3', 'is_active' => false], stock: 5);
    $foreign = searchProduct(['sku' => 'F-4', 'category_id' => $other->id]);

    expect(searchIds('F-'))->toBe([$stocked->id, $empty->id, $foreign->id])
        ->and(searchIds('F-', ['active' => false]))->toBe([$inactive->id])
        ->and(searchIds('F-', ['active' => null]))->toHaveCount(4)
        ->and(searchIds('F-', ['category_id' => $other->id]))->toBe([$foreign->id])
        ->and(searchIds('F-', ['only_available' => true]))->toBe([$stocked->id])
        ->and(searchIds('F-', ['only_available' => true, 'warehouse_id' => Warehouse::create(['name' => 'Norte'])->id]))->toBe([]);
});

test('results are capped', function () {
    foreach (range(1, 25) as $i) {
        searchProduct(['sku' => sprintf('CAP-%02d', $i)]);
    }

    expect(searchIds('CAP-'))->toHaveCount(20);
});

test('normalization makes model codes comparable', function (string $input, string $expected) {
    expect(Product::normalizeForSearch($input))->toBe($expected);
})->with([
    ['150sz', '150 sz'],
    ['DM-150', 'dm 150'],
    ['Balata 250z', 'balata 250 z'],
    ['  balata dm  200 ', 'balata dm 200'],
    ['BAF-040F', 'baf 040 f'],
    ['-Piñón, 14T', 'pinon 14 t'],
]);

test('the picker sends server data and clears the term', function () {
    $product = searchProduct(['barcode' => '0007'], stock: 3);

    Livewire::actingAs($this->user)->test(ProductSearch::class, ['module' => 'sales'])
        ->assertSeeHtml('wire:model.live.debounce.300ms="term"')
        ->set('term', '0007')->assertSee('Balata')
        ->call('select', $product->id)
        ->assertDispatched('product-selected', fn (string $event, array $data) => $data['product'] == ['id' => $product->id, 'name' => 'Balata', 'unit_price' => '100.00', 'apply_iva' => true, 'max_stock' => 3.0])
        ->assertSet('term', '')
        ->call('enter', '0007')->assertDispatched('product-selected')
        ->call('enter', 'no-existe')->assertNotDispatched('product-selected')->assertSet('term', 'no-existe');
});

test('the picker refuses inactive or out of stock products', function () {
    $empty = searchProduct(stock: 0);
    $inactive = searchProduct(['is_active' => false], stock: 5);

    Livewire::actingAs($this->user)->test(ProductSearch::class, ['module' => 'sales'])
        ->call('select', $empty->id)->assertNotDispatched('product-selected')->assertSee('Sin existencias')
        ->call('select', $inactive->id)->assertNotDispatched('product-selected')->assertSee('ya no está disponible');

    Livewire::actingAs($this->user)->test(ProductSearch::class, ['module' => 'quotes'])
        ->call('select', $empty->id)->assertDispatched('product-selected', fn (string $event, array $data) => ! array_key_exists('cost', $data['product']));
});

test('the picker requires the module permission', function () {
    $user = User::factory()->create(['warehouse_id' => $this->warehouse->id]);
    $user->syncPermissions([]);

    Livewire::actingAs($user)->test(ProductSearch::class, ['module' => 'sales'])->assertForbidden();
});

test('name search needs every word, in any order, and combines with filters', function () {
    $drum = searchProduct(['name' => 'Balata de freno trasero 125 Z, 150 SZ, DM-150', 'sku' => 'BAF-040F']);
    searchProduct(['name' => 'Balata delantera 1250']);

    foreach (['balata dm  150', 'balata 150sz', 'freno balat', '040F balata'] as $term) {
        expect(searchIds($term))->toBe([$drum->id], $term);
    }

    expect(searchIds('balata 125 z'))->toBe([$drum->id])
        ->and(searchIds('balata 126'))->toBe([])
        ->and(searchIds('balata', ['category_id' => Category::create(['name' => 'Otra'])->id]))->toBe([]);
});

test('configured synonyms are searched', function () {
    $product = searchProduct(['name' => 'Pastilla delantera']);
    config(['product-search.synonyms' => ['balata' => ['pastilla']]]);

    expect(searchIds('balata delantera'))->toBe([$product->id]);
});

test('the search text follows the product and can be rebuilt', function () {
    $product = searchProduct(['name' => 'Cadena 428', 'sku' => 'CAD-1']);
    expect($product->search_text)->toBe('xqcadena xq428 xqcad xq1');

    $product->update(['name' => 'Piñón 14T']);
    expect(searchIds('pinon'))->toBe([$product->id])
        ->and(searchIds('cadena'))->toBe([]);

    DB::table('products')->update(['search_text' => null]);
    $this->artisan('products:rebuild-search')->assertSuccessful();
    expect(searchIds('pinon'))->toBe([$product->id]);
});

test('a parent that passes no price overrides does not break the picker', function () {
    // Livewire envía null a las propiedades reactivas omitidas cuando el padre se vuelve a pintar.
    Livewire::actingAs($this->user)->test(ProductSearch::class, ['module' => 'quotes', 'prices' => null])->assertOk();
});

test('a scanned code is found even when another category is selected', function () {
    searchProduct(['barcode' => '999'], stock: 1);
    $other = Category::create(['name' => 'Motor']);

    Livewire::actingAs($this->user)->test(ProductSearch::class, ['module' => 'sales', 'categoryId' => $other->id])
        ->call('enter', '999')->assertDispatched('product-selected');
});
