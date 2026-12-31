<?php

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductSearchService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
| FULLTEXT real (MySQL/MariaDB). No corre con la suite normal y solo acepta una base terminada en "_test".
| InnoDB no ve filas sin confirmar, así que no usa transacciones: borra solo lo que crea.
*/

uses(TestCase::class);

const FULL_NAME = 'Balata de freno trasero tambor 125 Z, 150 SZ, 150 Z, 250 Z, DM 200, DM-150';

beforeEach(function () {
    if (! str_ends_with((string) DB::connection()->getDatabaseName(), '_test')) {
        $this->markTestSkipped('Requiere una base MySQL separada terminada en "_test".');
    }

    Artisan::call('migrate', ['--force' => true]);
    $this->category = Category::create(['name' => 'Prueba FULLTEXT']);
    $this->drum = Product::create(['category_id' => $this->category->id, 'name' => FULL_NAME, 'sku' => 'BAF-040F']);
    $this->chain = Product::create(['category_id' => $this->category->id, 'name' => 'Cadena de transmisión 428', 'sku' => 'CAD-428']);
});

afterEach(function () {
    if (isset($this->category)) {
        Product::query()->where('category_id', $this->category->id)->delete();
        $this->category->delete();
    }
});

function relevant(string $term): array
{
    return app(ProductSearchService::class)->search($term, ['category_id' => test()->category->id])->pluck('id')->all();
}

test('finds the drum brake pad', function (string $term) {
    expect(relevant($term))->toBe([$this->drum->id]);
})->with([
    'nombre completo' => FULL_NAME,
    'espacios dobles' => 'balata dm  200',
    'número y letra' => 'balata 125 z',
    'pegado' => 'balata 150sz',
    'mayúscula' => 'Balata 250z',
    'sku' => 'BAF-040F',
    'palabra vacía' => 'balata de freno',
    'palabra parcial' => 'balat tras',
    'escribiendo' => 'balata d',
]);

test('accents are ignored, numbers are not approximated and typos are not corrected', function () {
    expect(relevant('transmision'))->toBe([$this->chain->id])
        ->and(relevant('balata 126'))->toBe([])
        ->and(relevant('balta'))->toBe([]);
});

test('synonyms and renames are searched', function () {
    config(['product-search.synonyms' => ['pastilla' => ['balata']]]);
    expect(relevant('pastilla trasero'))->toBe([$this->drum->id]);

    $this->chain->update(['name' => 'Espejo lateral']);
    expect(relevant('espejo'))->toBe([$this->chain->id])
        ->and(relevant('transmision'))->toBe([]);
});
