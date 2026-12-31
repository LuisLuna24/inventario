<?php

use App\Livewire\Modules\Transfers\Form;
use App\Livewire\Modules\Transfers\Index;
use App\Livewire\Tables\Transfer\TransferTable;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Transfer;
use App\Models\TypeUser;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\TransferWorkflow;
use App\States\Transfer\Received;
use App\States\Transfer\Rejected;
use App\States\Transfer\Requested;
use App\States\Transfer\Saved;
use App\States\Transfer\Sent;
use Livewire\Livewire;

beforeEach(function () {
    grantModulePermissions();
    TypeUser::firstOrCreate(['name' => 'Operador']);

    $this->origin = Warehouse::create(['name' => 'Central', 'location' => 'A']);
    $this->destination = Warehouse::create(['name' => 'Norte', 'location' => 'B']);
    $this->sender = User::factory()->create(['warehouse_id' => $this->origin->id]);
    $this->receiver = User::factory()->create(['warehouse_id' => $this->destination->id]);
    $category = Category::create(['name' => 'General']);
    $this->product = Product::create(['category_id' => $category->id, 'name' => 'Cable', 'sku' => 'CAB', 'price' => 10, 'cost' => 4]);
    StockBalance::create(['warehouse_id' => $this->origin->id, 'product_id' => $this->product->id, 'physical_quantity' => 10, 'reserved_quantity' => 2]);
});

function stockOf(Warehouse $warehouse, Product $product): float
{
    return (float) StockBalance::where(['warehouse_id' => $warehouse->id, 'product_id' => $product->id])->value('physical_quantity');
}

function draftTransfer(string $quantity = '3'): Transfer
{
    Livewire::actingAs(test()->sender)->test(Form::class)
        ->set('destinationId', test()->destination->id)
        ->call('addProduct', test()->product->id)
        ->set('lines.0.quantity', $quantity)
        ->call('save')
        ->assertHasNoErrors();

    return Transfer::latest('id')->firstOrFail();
}

test('a draft does not move stock; sending and receiving move it exactly once', function () {
    $transfer = draftTransfer();

    expect($transfer->status)->toBeInstanceOf(Saved::class)
        ->and(stockOf($this->origin, $this->product))->toBe(10.0)
        ->and(Inventory::count())->toBe(0);

    Livewire::actingAs($this->sender)->test(Index::class)->call('send', $transfer->id)->call('send', $transfer->id);

    expect($transfer->fresh()->status)->toBeInstanceOf(Sent::class)
        ->and(stockOf($this->origin, $this->product))->toBe(7.0)
        ->and(stockOf($this->destination, $this->product))->toBe(0.0);

    Livewire::actingAs($this->sender)->test(Index::class)->call('receive', $transfer->id)->call('delete', $transfer->id);
    expect($transfer->fresh()->status)->toBeInstanceOf(Sent::class);

    Livewire::actingAs($this->receiver)->test(Index::class)->call('receive', $transfer->id)->call('receive', $transfer->id);

    expect($transfer->fresh()->status)->toBeInstanceOf(Received::class)
        ->and(stockOf($this->destination, $this->product))->toBe(3.0)
        ->and(Inventory::orderBy('id')->pluck('movement_type')->all())->toBe(['transfer_out', 'transfer_in']);
});

test('sending more than the available stock is rejected and creates nothing', function () {
    Livewire::actingAs($this->sender)->test(Form::class)
        ->set('destinationId', $this->destination->id)
        ->call('addProduct', $this->product->id)
        ->set('lines.0.quantity', '9')
        ->call('send')
        ->assertHasErrors('lines.0.quantity')
        ->assertSee('disponibles');

    expect(Transfer::count())->toBe(0)->and(stockOf($this->origin, $this->product))->toBe(10.0);
});

test('the form validates destination, lines and quantities', function () {
    Livewire::actingAs($this->sender)->test(Form::class)
        ->set('destinationId', $this->origin->id)
        ->call('save')
        ->assertHasErrors(['destinationId', 'lines']);

    Livewire::actingAs($this->sender)->test(Form::class)
        ->set('destinationId', $this->destination->id)
        ->set('lines', [['product_id' => $this->product->id, 'quantity' => '0'], ['product_id' => $this->product->id, 'quantity' => '1']])
        ->call('save')
        ->assertHasErrors(['lines.0.quantity', 'lines.0.product_id']);
});

test('a draft with a deactivated product shows why it cannot be saved', function () {
    $transfer = draftTransfer();
    $this->product->update(['is_active' => false]);

    Livewire::actingAs($this->sender)->test(Form::class, ['transfer' => $transfer])
        ->call('save')
        ->assertHasErrors('lines.0.product_id')
        ->assertSee('El producto ya no está disponible.');
});

test('a sent transfer can no longer be edited and permissions are checked on the server', function () {
    $transfer = draftTransfer();
    $form = Livewire::actingAs($this->sender)->test(Form::class, ['transfer' => $transfer]);
    app(TransferWorkflow::class)->send($transfer->id, $this->sender);

    $form->set('lines.0.quantity', '1')->call('save');
    expect((float) $transfer->items()->value('quantity'))->toBe(3.0);

    $this->receiver->revokePermissionTo('transfers.receive');
    Livewire::actingAs($this->receiver)->test(Index::class)->call('receive', $transfer->id)->assertForbidden();
});

test('pages render and drafts stay hidden from the destination', function () {
    $transfer = draftTransfer();

    $this->actingAs($this->sender);
    $this->get(route('transfers.index'))->assertOk();
    $this->get(route('transfers.create'))->assertOk()->assertSee('Nueva transferencia');
    $this->get(route('transfers.edit', $transfer))->assertOk();

    Livewire::actingAs($this->sender)->test(TransferTable::class)
        ->assertSee($transfer->folio)
        ->set('search', $transfer->folio)->assertSee($transfer->folio)
        ->set('search', 'Norte')->assertSee($transfer->folio)
        ->set('search', '')
        ->call('sortBy', 'origin_name')->assertSee($transfer->folio)
        ->call('sortBy', 'destination_name')->assertSee($transfer->folio);

    $this->actingAs($this->receiver)->get(route('transfers.show', $transfer))->assertNotFound();
    Livewire::actingAs($this->receiver)->test(TransferTable::class)->assertDontSee($transfer->folio);

    app(TransferWorkflow::class)->send($transfer->id, $this->sender);

    $this->actingAs($this->receiver)->get(route('transfers.show', $transfer))->assertOk()->assertSee('Marcar como recibido');
    $this->actingAs($this->sender)->get(route('transfers.edit', $transfer))->assertRedirect(route('transfers.show', $transfer));
});

test('the catalog is paginated, keeps added products and resets the page on search', function () {
    $category = Category::first();
    $added = collect(range(1, 20))->map(fn (int $i) => Product::create([
        'category_id' => $category->id, 'name' => sprintf('Prod %02d', $i), 'sku' => "P{$i}", 'price' => 1, 'cost' => 1,
    ]))->last();

    Livewire::actingAs($this->sender)->test(Form::class)
        ->assertSee('Prod 01')->assertDontSee('Prod 20')
        ->call('nextPage', 'productsPage')->assertSee('Prod 20')->assertDontSee('Prod 01')
        ->call('addProduct', $added->id)
        ->assertSet('paginators.productsPage', 2)
        ->assertViewHas('catalog', fn ($catalog) => $catalog->pluck('id')->contains($added->id));
});

function requestProducts(string $quantity = '5'): Transfer
{
    Livewire::actingAs(test()->receiver)->test(Form::class, ['isRequest' => true])
        ->set('originId', test()->origin->id)
        ->call('addProduct', test()->product->id)
        ->set('lines.0.quantity', $quantity)
        ->call('save')
        ->assertHasNoErrors();

    return Transfer::latest('id')->firstOrFail();
}

test('a request is accepted with adjusted quantities and keeps what was asked', function () {
    $transfer = requestProducts();

    expect($transfer->status)->toBeInstanceOf(Requested::class)
        ->and((int) $transfer->origin_warehouse_id)->toBe($this->origin->id)
        ->and((int) $transfer->destination_warehouse_id)->toBe($this->destination->id);

    $this->actingAs($this->receiver)->get(route('transfers.create', ['request' => 1]))->assertOk()->assertSee('Solicitar productos');
    $this->actingAs($this->receiver)->get(route('transfers.show', $transfer))->assertOk()->assertSee('Solicitado');

    // El solicitante no puede aceptar, rechazar ni enviar.
    $workflow = app(TransferWorkflow::class);
    expect(fn () => $workflow->accept($transfer->id, $this->receiver, []))->toThrow(DomainException::class)
        ->and(fn () => $workflow->reject($transfer->id, $this->receiver, 'no'))->toThrow(DomainException::class)
        ->and(fn () => $workflow->send($transfer->id, $this->receiver))->toThrow(DomainException::class)
        ->and(fn () => $workflow->send($transfer->id, $this->sender))->toThrow(DomainException::class);

    Livewire::actingAs($this->sender)->test(Form::class, ['transfer' => $transfer])
        ->assertSee('Responder solicitud')
        ->set('lines.0.quantity', '2')
        ->call('accept')
        ->assertHasNoErrors();

    expect($transfer->fresh()->status)->toBeInstanceOf(Saved::class)
        ->and(stockOf($this->origin, $this->product))->toBe(10.0)
        ->and(Inventory::count())->toBe(0);

    // El solicitante la sigue viendo; no se puede eliminar; editarla conserva lo solicitado.
    $this->actingAs($this->receiver)->get(route('transfers.show', $transfer))->assertOk();
    Livewire::actingAs($this->sender)->test(Index::class)->call('delete', $transfer->id);
    Livewire::actingAs($this->sender)->test(Form::class, ['transfer' => $transfer->fresh()])
        ->set('lines.0.quantity', '3')
        ->call('send')
        ->assertHasNoErrors();

    $item = $transfer->items()->firstOrFail();
    expect($transfer->fresh()->status)->toBeInstanceOf(Sent::class)
        ->and((float) $item->requested_quantity)->toBe(5.0)
        ->and((float) $item->quantity)->toBe(3.0)
        ->and(stockOf($this->origin, $this->product))->toBe(7.0);
});

test('rejecting needs a reason, is final and moves no stock', function () {
    $transfer = requestProducts();

    Livewire::actingAs($this->sender)->test(Form::class, ['transfer' => $transfer])
        ->call('reject')
        ->assertHasErrors('rejectionReason')
        ->set('rejectionReason', 'Sin existencias')
        ->call('reject')
        ->assertHasNoErrors();

    $transfer->refresh();
    expect($transfer->status)->toBeInstanceOf(Rejected::class)
        ->and($transfer->rejection_reason)->toBe('Sin existencias')
        ->and($transfer->status->transitionableStates($this->sender))->toBe([])
        ->and(Inventory::count())->toBe(0);

    $this->actingAs($this->receiver)->get(route('transfers.show', $transfer))->assertOk()->assertSee('Sin existencias');
});

test('accepting allows zero lines but not an empty shipment', function () {
    $transfer = requestProducts();
    $workflow = app(TransferWorkflow::class);

    expect(fn () => $workflow->accept($transfer->id, $this->sender, [$this->product->id => 0]))->toThrow(DomainException::class)
        ->and($transfer->fresh()->status)->toBeInstanceOf(Requested::class)
        ->and((float) $transfer->items()->value('quantity'))->toBe(5.0);
});

test('a zero line is neither shipped nor received', function () {
    $other = Product::create(['category_id' => $this->product->category_id, 'name' => 'Foco', 'sku' => 'FOC', 'price' => 2, 'cost' => 1]);
    $transfer = requestProducts();
    $transfer->items()->create(['product_id' => $other->id, 'quantity' => 4, 'requested_quantity' => 4, 'unit_cost' => 1]);
    $workflow = app(TransferWorkflow::class);

    $workflow->accept($transfer->id, $this->sender, [$this->product->id => 2, $other->id => 0]);
    $workflow->send($transfer->id, $this->sender);
    $workflow->receive($transfer->id, $this->receiver);

    expect($transfer->fresh()->status)->toBeInstanceOf(Received::class)
        ->and(Inventory::orderBy('id')->pluck('movement_type')->all())->toBe(['transfer_out', 'transfer_in'])
        ->and(stockOf($this->origin, $this->product))->toBe(8.0)
        ->and(stockOf($this->destination, $this->product))->toBe(2.0)
        ->and(stockOf($this->destination, $other))->toBe(0.0)
        ->and($transfer->items()->orderBy('id')->pluck('requested_quantity')->map(fn ($q) => (float) $q)->all())->toBe([5.0, 4.0]);
});

test('the type filter separates requests made to me from mine', function () {
    $direct = draftTransfer();
    $request = requestProducts();

    Livewire::actingAs($this->sender)->test(TransferTable::class)
        ->assertSeeHtmlInOrder([$request->folio, 'data-column="is_request"', 'Me solicitaron'])
        ->assertSee($direct->folio);

    // El filtro se fija al montar: tras un set() la tabla solo re-renderiza un fragmento.
    Livewire::actingAs($this->sender)->test(TransferTable::class, ['filters' => ['is_request' => ['value' => 'incoming', 'type' => 'select']]])
        ->assertSee($request->folio)->assertDontSee($direct->folio);

    Livewire::actingAs($this->receiver)->test(TransferTable::class, ['filters' => ['is_request' => ['value' => 'outgoing', 'type' => 'select']]])
        ->assertSeeHtmlInOrder([$request->folio, 'data-column="is_request"', 'Yo solicité'])
        ->assertDontSee($direct->folio);
});
