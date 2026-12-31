<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\ProductSearchService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
| No corre con la suite normal y nunca borra datos: solo acepta una base cuyo nombre termine en "_perf".
| Uso: ver docs/busqueda-productos.md.
*/

uses(TestCase::class);

test('search latency with many products', function () {
    if (! str_ends_with((string) DB::connection()->getDatabaseName(), '_perf')) {
        $this->markTestSkipped('Requiere una base separada terminada en "_perf".');
    }

    Artisan::call('migrate', ['--force' => true]);
    $total = (int) env('PERF_PRODUCTS', 100000);
    $category = Category::query()->firstOrCreate(['name' => 'Rendimiento']);
    $warehouse = Warehouse::query()->firstOrCreate(['name' => 'Rendimiento']);

    $words = ['Balata', 'Cadena', 'Filtro', 'Bujía', 'Cable', 'Espejo', 'Llanta', 'Piñón'];
    for ($i = DB::table('products')->count() + 1; $i <= $total; $i += 2000) {
        DB::table('products')->insert(array_map(function (int $n) use ($words, $category): array {
            $name = $words[$n % count($words)]." modelo {$n}";
            $sku = sprintf('PERF-%07d', $n);

            return ['category_id' => $category->id, 'name' => $name, 'sku' => $sku, 'barcode' => sprintf('%013d', $n),
                'search_text' => Product::buildSearchText($name, $sku), 'price' => 10, 'cost' => 5];
        }, range($i, min($i + 1999, $total))));
    }
    // La mitad de los productos con existencia, para medir el filtro de disponibilidad.
    DB::insert('insert ignore into stock_balances (warehouse_id, product_id, physical_quantity, reserved_quantity) select ?, id, 5, 0 from products where id % 2 = 0', [$warehouse->id]);

    $cases = [
        'código de barras' => [sprintf('%013d', intdiv($total, 2)), []],
        'SKU exacto' => [sprintf('PERF-%07d', $total - 1), []],
        'SKU parcial' => ['PERF-00001', []],
        'palabra común' => ['balata', []],
        'dos palabras' => ['balata modelo', []],
        'palabra común con existencia' => ['balata', ['only_available' => true, 'warehouse_id' => $warehouse->id]],
    ];

    foreach ($cases as $label => [$term, $filters]) {
        $times = [];
        for ($i = 0; $i < 20; $i++) {
            $start = hrtime(true);
            $found = app(ProductSearchService::class)->search($term, $filters);
            $times[] = (hrtime(true) - $start) / 1e6;
        }
        sort($times);
        fwrite(STDERR, sprintf("\n%s (%d productos): mediana %.1f ms, máx %.1f ms", $label, $total, $times[10], $times[19]));
        expect($found)->not->toBeEmpty();
    }
});
