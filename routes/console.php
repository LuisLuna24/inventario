<?php

use App\Models\Product;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('products:rebuild-search', function () {
    $this->info(Product::rebuildSearchText().' productos actualizados.');
})->purpose('Regenera el texto de búsqueda de los productos cargados sin eventos');
