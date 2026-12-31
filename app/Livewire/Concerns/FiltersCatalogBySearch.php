<?php

namespace App\Livewire\Concerns;

use App\Services\ProductSearchService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** Cards de catálogo filtradas por el término de ProductSearch (modo "cards"). */
trait FiltersCatalogBySearch
{
    public string $productSearch = '';

    /**
     * @param  Builder<\App\Models\Product>  $query  Consulta de las cards, con sus filtros y columnas de stock.
     * @param  array<string, mixed>  $filters  category_id y supplier_id, igual que el buscador.
     * @param  array<int, string>  $columns
     */
    protected function catalogPage(Builder $query, array $filters = [], array $columns = ['*']): LengthAwarePaginator
    {
        if (trim($this->productSearch) === '') {
            return $query->paginate(16, $columns, 'productsPage');
        }

        $ids = app(ProductSearchService::class)->search($this->productSearch, $filters)->modelKeys();
        $position = array_flip($ids);

        // Página 1 explícita: no toca la página en la que estaba el usuario, que vuelve al borrar.
        $page = $query->whereKey($ids)->paginate((int) config('product-search.limit'), $columns, 'productsPage', 1);

        return $page->setCollection($page->getCollection()->sortBy(fn ($product): int => $position[$product->id])->values());
    }
}
