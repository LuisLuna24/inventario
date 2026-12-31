<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

/**
 * Código de barras y SKU por índice; nombre con FULLTEXT (MySQL y MariaDB). Sin corrección ortográfica.
 *
 * @phpstan-type Filters array<string, mixed>
 *
 * Filtros: warehouse_id, category_id, supplier_id, active (true, false o null = todos), only_available.
 */
class ProductSearchService
{
    /**
     * @param  Filters  $filters
     * @return Collection<int, Product>
     */
    public function search(string $term, array $filters = []): Collection
    {
        $term = trim($term);
        $limit = (int) config('product-search.limit');

        if ($term === '') {
            return new Collection;
        }

        // El código de barras exacto manda: no se mezcla con coincidencias aproximadas.
        $ids = $this->query($filters)->where('barcode', $term)->limit($limit)->pluck('id');

        if ($ids->isEmpty()) {
            $ids = $this->query($filters)->where('sku', $term)->limit($limit)->pluck('id');
            $exactSku = $ids->isNotEmpty();

            if (mb_strlen($term) >= config('product-search.min_chars')) {
                $prefix = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
                $ids = $ids->concat($this->query($filters)->whereRaw("sku like ? escape '!'", [$prefix])->orderBy('sku')->limit($limit)->pluck('id'));

                // Un SKU exacto o una lista ya llena no necesitan buscar por nombre (es la consulta cara).
                if (! $exactSku && $ids->count() < $limit) {
                    $ids = $ids->concat($this->nameIds($term, $filters, $limit));
                }
            }
        }

        return $this->hydrate($ids->unique()->values()->all(), $filters, $limit);
    }

    /**
     * Coincidencia exacta de código de barras y, si no hay, de SKU (lector o Enter).
     *
     * @param  Filters  $filters
     * @return Collection<int, Product>
     */
    public function findByCode(string $code, array $filters = []): Collection
    {
        $code = trim($code);

        if ($code === '') {
            return new Collection;
        }

        foreach (['barcode', 'sku'] as $column) {
            $ids = $this->query($filters)->where($column, $code)->limit(2)->pluck('id')->all();

            if ($ids !== []) {
                return $this->hydrate($ids, $filters, 2);
            }
        }

        return new Collection;
    }

    /**
     * Revalida en MySQL un producto elegido; null si ya no cumple los filtros.
     *
     * @param  Filters  $filters
     */
    public function find(int $id, array $filters = []): ?Product
    {
        return $this->hydrate([$id], $filters, 1)->first();
    }

    /**
     * @param  Filters  $filters
     * @return BaseCollection<int, mixed>
     */
    private function nameIds(string $term, array $filters, int $limit): BaseCollection
    {
        $words = array_values(array_filter(explode(' ', Product::normalizeForSearch($term)), fn (string $word): bool => $word !== ''));

        if ($words === []) {
            return new BaseCollection;
        }

        $synonyms = (array) config('product-search.synonyms');
        $groups = [];

        foreach ($words as $i => $word) {
            // La última palabra puede estar a medias; los números intermedios deben ser exactos.
            $partial = $i === array_key_last($words) || (strlen($word) >= 3 && ! is_numeric($word));
            $groups[] = [[$word, ...($synonyms[$word] ?? [])], $partial];
        }

        $query = $this->query($filters);

        // Solo para las pruebas con SQLite, que no tiene FULLTEXT: filtra igual, pero sin relevancia.
        if (! in_array($query->getModel()->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach ($groups as [$alternatives, $partial]) {
                $query->where(function (Builder $q) use ($alternatives, $partial): void {
                    foreach ($alternatives as $word) {
                        $q->orWhereRaw("(' ' || search_text || ' ') like ?", ['% xq'.$word.($partial ? '%' : ' %')]);
                    }
                });
            }

            return $query->orderBy('name')->limit($limit)->pluck('id');
        }

        // Las palabras ya solo tienen a-z y 0-9: no pueden inyectar operadores de búsqueda.
        $boolean = implode(' ', array_map(function (array $group): string {
            [$alternatives, $partial] = $group;
            $terms = array_map(fn (string $word): string => 'xq'.$word.($partial ? '*' : ''), $alternatives);

            return count($terms) === 1 ? '+'.$terms[0] : '+('.implode(' ', $terms).')';
        }, $groups));

        $match = 'match(search_text) against (? in boolean mode)';

        return $query->whereRaw($match, [$boolean])->orderByRaw($match.' desc', [$boolean])
            ->orderBy('name')->orderBy('id')->limit($limit)->pluck('id');
    }

    /** @param  Filters  $filters */
    private function active(array $filters): ?bool
    {
        return array_key_exists('active', $filters) ? $filters['active'] : true;
    }

    /**
     * @param  Filters  $filters
     * @return Builder<Product>
     */
    private function query(array $filters): Builder
    {
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);

        return Product::query()
            ->when($this->active($filters) !== null, fn (Builder $q) => $q->where('is_active', $this->active($filters)))
            ->when(filled($filters['category_id'] ?? null), fn (Builder $q) => $q->where('category_id', $filters['category_id']))
            ->when(filled($filters['supplier_id'] ?? null), fn (Builder $q) => $q->where('supplier_id', $filters['supplier_id']))
            ->when(! empty($filters['only_available']), fn (Builder $q) => $q->whereHas('stockBalances', fn (Builder $b) => $b
                ->where('warehouse_id', $warehouseId)->whereColumn('physical_quantity', '>', 'reserved_quantity')));
    }

    /**
     * Carga los productos en el orden de relevancia, con la existencia del almacén.
     *
     * @param  array<int, int>  $ids
     * @param  Filters  $filters
     * @return Collection<int, Product>
     */
    private function hydrate(array $ids, array $filters, int $limit): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $warehouse = fn (Builder $q) => $q->where('warehouse_id', (int) ($filters['warehouse_id'] ?? 0));
        $position = array_flip($ids);

        return $this->query($filters)
            ->whereKey($ids)
            ->withSum(['stockBalances as physical_stock' => $warehouse], 'physical_quantity')
            ->withSum(['stockBalances as reserved_stock' => $warehouse], 'reserved_quantity')
            ->get()
            ->sortBy(fn (Product $product): int => $position[$product->id])
            ->take($limit)
            ->values();
    }
}
