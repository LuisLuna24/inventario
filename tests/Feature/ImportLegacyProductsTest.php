<?php

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Artisan;

function legacySql(array $rows): string
{
    $columns = '`id`, `category_id`, `name`, `description`, `sku`, `barcode`, `price`, `cost`, `apply_iva`, `cost_package`, `units_package`, `stock`, `min_stock`, `porcent`, `created_at`, `updated_at`, `supplier_id`';

    return "INSERT INTO `products` ($columns) VALUES\n".implode(",\n", $rows).";\n";
}

function importFixture(string $sql): int
{
    $path = tempnam(sys_get_temp_dir(), 'products-');
    file_put_contents($path, $sql);
    try {
        return Artisan::call('inventory:import-products', ['path' => $path, '--warehouse' => 1, '--created-by' => 1]);
    } finally {
        unlink($path);
    }
}

test('imports legacy products with initial stock and is safe to repeat', function () {
    $category = Category::create(['name' => 'Refacciones', 'porcent' => 0]);
    $supplier = Supplier::create(['name' => 'Proveedor']);
    Warehouse::create(['name' => 'Principal']);
    User::factory()->create(['warehouse_id' => 1]);
    $longName = str_repeat('A', 255);
    $sql = legacySql([
        "(10, {$category->id}, '$longName', NULL, 'A-10', NULL, 100.00, 20.00, 1, NULL, NULL, 3, 1, 0, '2026-01-01 00:00:00', '2026-01-01 00:00:00', {$supplier->id})",
        "(11, {$category->id}, 'Sin stock', NULL, 'A-11', NULL, 50.00, 10.00, 0, NULL, NULL, 0, 1, 0, NULL, NULL, NULL)",
    ]);

    expect(importFixture($sql))->toBe(0);
    $product = Product::findOrFail(10);
    expect($product->name)->toBe($longName)
        ->and($product->supplier_id)->toBe($supplier->id)
        ->and($product->cost_iva)->toBe('23.2000')
        ->and(Product::findOrFail(11)->cost_iva)->toBe('10.0000')
        ->and(StockBalance::count())->toBe(1)
        ->and(Inventory::count())->toBe(1)
        ->and($product->inventories()->first()->movement_type)->toBe('initial_import')
        ->and($product->inventories()->first()->quantity_balance)->toBe('3.000');

    StockBalance::firstOrFail()->update(['physical_quantity' => 2]);
    expect(importFixture($sql))->toBe(0)
        ->and(Product::count())->toBe(2)
        ->and(Inventory::count())->toBe(1)
        ->and(StockBalance::firstOrFail()->physical_quantity)->toBe('2.000');
});

test('unescapes MySQL strings from the dump', function () {
    Category::create(['name' => 'Refacciones', 'porcent' => 0]);
    Warehouse::create(['name' => 'Principal']);
    User::factory()->create(['warehouse_id' => 1]);
    $row = <<<'SQL'
    (10, 1, 'Casco \"DOT\" d\'oro', 'Color: Azul\nMaterial: Plástico', 'SKU-A', NULL, 100, 20, 1, NULL, NULL, 0, 1, 0, NULL, NULL, NULL)
    SQL;

    expect(importFixture(legacySql([$row])))->toBe(0)
        ->and(Product::findOrFail(10)->name)->toBe('Casco "DOT" d\'oro')
        ->and(Product::findOrFail(10)->description)->toBe("Color: Azul\nMaterial: Plástico");
});

test('rejects invalid references and duplicate identifiers without partial writes', function () {
    Category::create(['name' => 'Refacciones', 'porcent' => 0]);
    Warehouse::create(['name' => 'Principal']);
    User::factory()->create(['warehouse_id' => 1]);
    $good = "(10, 1, 'Bueno', NULL, 'SKU-A', NULL, 100, 20, 1, NULL, NULL, 3, 1, 0, NULL, NULL, NULL)";
    $badReference = "(11, 999, 'Malo', NULL, 'SKU-B', NULL, 100, 20, 1, NULL, NULL, 2, 1, 0, NULL, NULL, NULL)";
    $duplicate = "(11, 1, 'Duplicado', NULL, 'SKU-A', NULL, 100, 20, 1, NULL, NULL, 2, 1, 0, NULL, NULL, NULL)";

    expect(importFixture(legacySql([$good, $badReference])))->toBe(1)
        ->and(importFixture(legacySql([$good, $duplicate])))->toBe(1)
        ->and(Product::count())->toBe(0)
        ->and(StockBalance::count())->toBe(0)
        ->and(Inventory::count())->toBe(0);
});
