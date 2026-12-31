<?php

use App\Livewire\Components\ProductSearch;
use App\Livewire\Modules\InventoryAdjustments\Form as AdjustmentForm;
use App\Livewire\Modules\Purchases\Form as PurchaseForm;
use App\Livewire\Modules\Quotes\Form as QuoteForm;
use App\Livewire\Modules\Sales\Form as SaleForm;
use App\Livewire\Modules\Transfers\Form as TransferForm;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use Livewire\Livewire;

beforeEach(function () {
    grantModulePermissions();
    $this->warehouse = Warehouse::create(['name' => 'Central']);
    $this->category = Category::create(['name' => 'Frenos']);
    $this->user = User::factory()->create(['warehouse_id' => $this->warehouse->id]);
    foreach (range(1, 20) as $i) {
        Product::create(['category_id' => $this->category->id, 'name' => sprintf('Balata %02d', $i), 'sku' => sprintf('BAL-%02d', $i), 'price' => 100, 'cost' => 40, 'is_active' => true]);
    }
});

test('cards follow the search term and return to the same page when it is cleared', function (string $form, string $view) {
    Livewire::actingAs($this->user)->test($form)
        ->call('nextPage', 'productsPage')
        ->set('productSearch', 'Balata')
        ->assertViewHas($view, fn ($cards) => $cards->count() === 20 && ! $cards->hasPages() && $cards->first()->name === 'Balata 01')
        ->set('productSearch', 'BAL-07')
        ->assertViewHas($view, fn ($cards) => $cards->pluck('sku')->all() === ['BAL-07'])
        ->set('productSearch', 'nada de nada')->assertSee('No se encontraron productos.')
        ->set('productSearch', 'x')->assertSee('Escribe al menos 2 caracteres.')
        ->set('productSearch', '')
        ->assertSet('paginators.productsPage', 2)
        ->assertViewHas($view, fn ($cards) => $cards->pluck('name')->first() === 'Balata 17');
})->with([
    'sales' => [SaleForm::class, 'products'],
    'quotes' => [QuoteForm::class, 'products'],
    'purchases' => [PurchaseForm::class, 'catalogProducts'],
    'adjustments' => [AdjustmentForm::class, 'catalogProducts'],
    'transfers' => [TransferForm::class, 'catalog'],
]);

test('cards mode has no dropdown and keeps enter and select working', function () {
    Livewire::actingAs($this->user)->test(ProductSearch::class, ['module' => 'quotes', 'cards' => true])
        ->set('term', 'Balata')->assertDontSeeHtml('role="listbox"')
        ->call('enter', 'BAL-03')->assertDispatched('product-selected')->assertSet('term', '');
});

test('cards keep the search relevance order instead of the alphabetical one', function () {
    foreach (['AB-1' => 'Zeta', 'AB-10' => 'Alfa'] as $sku => $name) {
        Product::create(['category_id' => $this->category->id, 'name' => $name, 'sku' => $sku, 'price' => 100, 'cost' => 40, 'is_active' => true]);
    }

    Livewire::actingAs($this->user)->test(SaleForm::class)
        ->set('productSearch', 'AB-1')
        ->assertViewHas('products', fn ($cards) => $cards->pluck('name')->all() === ['Zeta', 'Alfa']);
});
