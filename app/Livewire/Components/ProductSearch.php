<?php

namespace App\Livewire\Components;

use App\Models\Product;
use App\Services\ProductSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Modelable;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Buscador reutilizable. Al elegir emite "product-selected" con datos leídos de MySQL;
 * cada módulo decide qué hacer con ellos y vuelve a validar al guardar.
 */
class ProductSearch extends Component
{
    #[Locked]
    public string $module;

    #[Reactive]
    public int|string|null $warehouseId = null;

    #[Reactive]
    public int|string|null $categoryId = null;

    #[Reactive]
    public int|string|null $supplierId = null;

    /** @var array<int, mixed> Precios que sustituyen al de lista (venta desde presupuesto). */
    #[Reactive]
    public ?array $prices = [];

    /** En modo cards no hay desplegable: el formulario filtra sus cards con este término. */
    #[Locked]
    public bool $cards = false;

    #[Modelable]
    public string $term = '';

    public string $notice = '';

    public function boot(): void
    {
        // Antes de hidratar no hay módulo todavía; mount() cubre la primera carga.
        if (isset($this->module)) {
            $this->authorizeModule();
        }
    }

    public function mount(string $module): void
    {
        $this->module = $module;
        $this->authorizeModule();
    }

    public function updatedTerm(): void
    {
        $this->notice = '';
    }

    public function select(int $id): void
    {
        $product = app(ProductSearchService::class)->find($id, $this->filters());

        if ($product === null) {
            $this->notice = 'El producto ya no está disponible.';

            return;
        }

        $this->pick($product);
    }

    /** Enter o lector: primero el código exacto; si no hay uno solo, muestra la lista. */
    public function enter(string $value): void
    {
        // Un código escaneado vale aunque la cuadrícula esté filtrada por otra categoría.
        $matches = app(ProductSearchService::class)->findByCode($value, ['category_id' => null] + $this->filters());

        if ($matches->count() === 1) {
            $this->pick($matches->first());

            return;
        }

        $this->term = trim($value);
        $this->notice = $matches->isEmpty() ? '' : 'Hay varios productos con ese código; elige uno.';
    }

    public function render(): View
    {
        return view('livewire.components.product-search', [
            'results' => $this->cards ? new Collection : app(ProductSearchService::class)->search($this->term, $this->filters()),
            'requireStock' => (bool) $this->settings()['require_stock'],
        ]);
    }

    private function pick(Product $product): void
    {
        $available = max((float) $product->physical_stock - (float) $product->reserved_stock, 0);

        if ($this->settings()['require_stock'] && $available < 1) {
            $this->notice = "Sin existencias: {$product->name}";

            return;
        }

        $this->term = '';
        $this->notice = '';
        $this->dispatch('product-selected', product: $this->payload($product, $available));
    }

    /**
     * Cada módulo recibe solo lo que usa; el costo nunca llega a ventas ni presupuestos.
     *
     * @return array<string, mixed>
     */
    private function payload(Product $product, float $available): array
    {
        $base = ['id' => $product->id, 'name' => $product->name];
        $sku = $product->sku ?: ($product->barcode ?: '#'.$product->id);

        return $base + match ($this->module) {
            'sales' => [
                'unit_price' => (string) ($this->prices[$product->id] ?? $product->price),
                'apply_iva' => (bool) $product->apply_iva,
                'max_stock' => floor($available),
            ],
            'quotes' => [
                'unit_price' => (string) $product->price,
                'apply_iva' => (bool) $product->apply_iva,
            ],
            'purchases' => [
                'supplier_id' => $product->supplier_id,
                'sku' => $sku,
                'unit_cost' => number_format((float) $product->cost, 2, '.', ''),
                'piece_cost' => number_format((float) $product->cost, 2, '.', ''),
                'package_cost' => $product->cost_package !== null ? number_format((float) $product->cost_package, 2, '.', '') : '',
                'units_per_package' => (string) ($product->units_package ?? ''),
                'apply_iva' => (bool) $product->apply_iva,
            ],
            'inventory-adjustments' => [
                'sku' => $sku,
                'physical_stock' => (float) $product->physical_stock,
                'reserved_stock' => (float) $product->reserved_stock,
                'cost' => (float) $product->cost,
            ],
            default => [],
        };
    }

    /** @return array<string, mixed> */
    private function filters(): array
    {
        $settings = $this->settings();

        return [
            'warehouse_id' => $settings['warehouse'] === 'user' ? auth()->user()->warehouse_id : $this->warehouseId,
            'category_id' => $this->categoryId,
            'supplier_id' => $this->supplierId,
            'active' => true,
            'only_available' => $settings['only_available'],
        ];
    }

    /** @return array<string, mixed> */
    private function settings(): array
    {
        return config("product-search.modules.{$this->module}") ?? abort(404);
    }

    private function authorizeModule(): void
    {
        abort_unless(auth()->user()?->canAny($this->settings()['permissions']), 403);
    }
}
