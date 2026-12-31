<?php

namespace App\Livewire\Modules\Catalogs\Products;

use App\Models\Product;
use App\Models\Warehouse;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class Index extends Component
{
    public bool $stockModal = false;

    public ?int $stockProductId = null;

    #[On('show-product-stock')]
    public function showStock(int $rowId): void
    {
        abort_unless(auth()->user()?->can('products.view'), 403);
        $this->stockProductId = Product::findOrFail($rowId)->id;
        $this->stockModal = true;
    }

    #[On('delete-product')]
    public function delete(int|string $rowId): void
    {
        abort_unless(auth()->user()?->can('products.delete'), 403);
        $product = Product::findOrFail($rowId);

        if ($this->hasDependencies($product)) {
            Flux::toast(
                heading: 'No se puede eliminar',
                text: 'El producto está relacionado con otros registros.',
                variant: 'warning',
            );

            return;
        }

        try {
            $product->delete();
        } catch (Throwable) {
            Flux::toast(
                heading: 'No se puede eliminar',
                text: 'El producto está relacionado con otros registros.',
                variant: 'warning',
            );

            return;
        }

        Flux::toast(
            heading: 'Producto eliminado',
            text: 'El producto se ha eliminado correctamente.',
            variant: 'success',
        );
        $this->dispatch('pg:eventRefresh-productTable');
    }

    public function render(): View
    {
        $product = $this->stockProductId ? Product::find($this->stockProductId) : null;

        return view('livewire.modules.catalogs.products.index', [
            'stockProduct' => $product,
            'warehouses' => $product
                ? Warehouse::query()
                    ->where('is_active', true)
                    ->with(['stockBalances' => fn ($query) => $query->where('product_id', $product->id)])
                    ->orderBy('name')
                    ->get()
                : collect(),
        ]);
    }

    private function hasDependencies(Product $product): bool
    {
        if ($product->images()->exists()) {
            return true;
        }

        $references = [
            'stock_balances',
            'product_tags',
            'quote_items',
            'layaway_items',
            'sale_items',
            'purchase_items',
            'purchase_order_items',
            'exchange_issued_items',
            'transfer_items',
            'inventories',
            'inventory_adjustment_items',
            'delivery_note_items',
        ];

        foreach ($references as $table) {
            if (DB::table($table)->where('product_id', $product->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
