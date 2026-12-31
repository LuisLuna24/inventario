<?php

namespace App\Livewire\Modules\Transfers;

use App\Livewire\Concerns\FiltersCatalogBySearch;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Transfer;
use App\Models\Warehouse;
use App\Services\Inventory\TransferWorkflow;
use App\States\Transfer\Requested;
use App\States\Transfer\Saved;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Form extends Component
{
    use FiltersCatalogBySearch;
    use WithPagination;

    #[Locked]
    public ?int $transferId = null;

    /** Solicitud de productos: el almacén del usuario pide y otro surte. */
    #[Locked]
    public bool $isRequest = false;

    /** El origen está respondiendo una solicitud pendiente. */
    #[Locked]
    public bool $responding = false;

    public int|string|null $originId = null;

    public int|string|null $destinationId = null;

    public string $rejectionReason = '';

    public string $observation = '';

    /** @var array<int, array{product_id: int, quantity: string}> */
    public array $lines = [];

    public function mount(?Transfer $transfer = null, bool $isRequest = false): void
    {
        $this->authorizeForm($transfer?->exists ? 'transfers.update' : 'transfers.create');

        if (! $transfer?->exists) {
            $this->isRequest = $isRequest;

            return;
        }

        abort_unless($transfer->status->equals(Saved::class, Requested::class) && (int) $transfer->origin_warehouse_id === (int) auth()->user()->warehouse_id, 404);

        $this->transferId = $transfer->id;
        $this->isRequest = (bool) $transfer->is_request;
        $this->responding = $transfer->status->equals(Requested::class);
        $this->destinationId = $transfer->destination_warehouse_id;
        $this->observation = (string) $transfer->observation;
        $this->lines = $transfer->items()->orderBy('id')->get()
            ->map(fn ($item): array => ['product_id' => $item->product_id, 'quantity' => (string) (float) $item->quantity])
            ->all();
    }

    public function addProduct(int $productId): void
    {
        if ($this->isLocked()) {
            return;
        }

        if (! collect($this->lines)->contains('product_id', $productId)
            && Product::query()->whereKey($productId)->where('is_active', true)->exists()) {
            $this->lines[] = ['product_id' => $productId, 'quantity' => '1'];
        }

        $this->resetValidation();
    }

    public function removeLine(int $index): void
    {
        if ($this->isLocked()) {
            return;
        }

        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->persist(false);
    }

    public function send(): void
    {
        $this->persist(true);
    }

    public function accept(): void
    {
        $this->authorizeForm('transfers.update');

        $validated = $this->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gte:0', 'max:9999999', 'decimal:0,3'],
        ], $this->messages());

        try {
            app(TransferWorkflow::class)->accept((int) $this->transferId, auth()->user(), array_column($validated['lines'], 'quantity', 'product_id'));
        } catch (DomainException $exception) {
            Flux::toast(heading: 'No se pudo aceptar', text: $exception->getMessage(), variant: 'warning');

            return;
        }

        Flux::toast(heading: 'Solicitud aceptada', text: 'Quedó en Guardado; no se movió inventario.', variant: 'success');
        $this->redirectRoute('transfers.edit', [$this->transferId], navigate: true);
    }

    public function reject(): void
    {
        $this->authorizeForm('transfers.update');
        $this->validate(['rejectionReason' => ['required', 'string', 'max:500']], ['rejectionReason.required' => 'Captura el motivo del rechazo.']);

        try {
            app(TransferWorkflow::class)->reject((int) $this->transferId, auth()->user(), $this->rejectionReason);
        } catch (DomainException $exception) {
            Flux::toast(heading: 'No se pudo rechazar', text: $exception->getMessage(), variant: 'warning');

            return;
        }

        Flux::toast(heading: 'Solicitud rechazada', text: 'No se movió inventario.', variant: 'success');
        $this->redirectRoute('transfers.show', [$this->transferId], navigate: true);
    }

    public function render(): View
    {
        $originId = (int) auth()->user()->warehouse_id;
        $productIds = array_column($this->lines, 'product_id');

        $catalog = $this->catalogPage(Product::query()
            ->where('is_active', true)
            ->orderBy('name'), [], ['id', 'name', 'sku', 'barcode', 'min_stock']);

        $available = StockBalance::query()
            ->where('warehouse_id', $originId)
            ->whereIn('product_id', [...$productIds, ...$catalog->pluck('id')])
            ->get()
            ->mapWithKeys(fn (StockBalance $balance): array => [
                $balance->product_id => max(round((float) $balance->physical_quantity - (float) $balance->reserved_quantity, 3), 0),
            ]);

        return view('livewire.modules.transfers.form', [
            'origin' => Warehouse::find($originId),
            'destinations' => Warehouse::query()->where('is_active', true)->whereKeyNot($originId)->orderBy('name')->get(['id', 'name']),
            'products' => Product::query()->whereIn('id', $productIds)->get(['id', 'name', 'sku', 'barcode'])->keyBy('id'),
            'catalog' => $catalog,
            'available' => $available,
            'locked' => $this->isLocked(),
            'requested' => $this->isLocked()
                ? Transfer::findOrFail($this->transferId)->items()->pluck('requested_quantity', 'product_id')
                : collect(),
        ]);
    }

    /** Una solicitud ya creada tiene fijos sus almacenes y productos; solo se ajustan cantidades. */
    private function isLocked(): bool
    {
        return $this->isRequest && $this->transferId !== null;
    }

    private function persist(bool $send): void
    {
        $this->authorizeForm($this->transferId ? 'transfers.update' : 'transfers.create');
        abort_if($send && ! auth()->user()->can('transfers.send'), 403);

        $user = auth()->user();
        $locked = $this->isLocked();
        $newRequest = $this->isRequest && $this->transferId === null;
        abort_if($send && $newRequest, 403);

        $rules = [
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => $locked
                ? ['required', 'integer']
                : ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('is_active', true)],
            'lines.*.quantity' => ['required', 'numeric', $locked ? 'gte:0' : 'gt:0', 'max:9999999', 'decimal:0,3'],
        ];

        if (! $locked) {
            // Al solicitar se elige quién surte; al enviar, quién recibe.
            $rules[$newRequest ? 'originId' : 'destinationId'] = ['required', 'integer', Rule::notIn([$user->warehouse_id]), Rule::exists('warehouses', 'id')->where('is_active', true)];
            $rules['observation'] = ['nullable', 'string', 'max:500'];
        }

        $validated = $this->validate($rules, $this->messages());

        $workflow = app(TransferWorkflow::class);

        try {
            $id = DB::transaction(function () use ($validated, $user, $send, $workflow, $locked, $newRequest): int {
                $transfer = $this->transferId
                    ? $workflow->lockDraft($this->transferId, $user)
                    : new Transfer([
                        'origin_warehouse_id' => $newRequest ? $validated['originId'] : $user->warehouse_id,
                        'created_by' => $user->id,
                        'status' => $newRequest ? Requested::class : Saved::class,
                        'is_request' => $newRequest,
                    ]);

                if ($locked) {
                    $workflow->setQuantities($transfer, array_column($validated['lines'], 'quantity', 'product_id'));
                } else {
                    $costs = Product::query()->whereIn('id', array_column($validated['lines'], 'product_id'))->pluck('cost', 'id');
                    $items = array_map(fn (array $line): array => [
                        'product_id' => (int) $line['product_id'],
                        'quantity' => $line['quantity'],
                        'requested_quantity' => $newRequest ? $line['quantity'] : null,
                        'unit_cost' => $costs[$line['product_id']] ?? 0,
                    ], array_values($validated['lines']));

                    $transfer->fill([
                        'destination_warehouse_id' => $newRequest ? $user->warehouse_id : $validated['destinationId'],
                        'observation' => $validated['observation'] ?: null,
                        'date' => now(),
                        'total' => round(array_sum(array_map(fn (array $item): float => (float) $item['quantity'] * (float) $item['unit_cost'], $items)), 2),
                    ])->save();

                    $transfer->items()->delete();
                    $transfer->items()->createMany($items);
                }

                if ($send) {
                    $workflow->send($transfer->id, $user);
                }

                return $transfer->id;
            }, 3);
        } catch (DomainException $exception) {
            Flux::toast(heading: 'No se pudo guardar', text: $exception->getMessage(), variant: 'warning');

            return;
        }

        // Ya con id, un segundo clic no puede crear otra transferencia.
        $this->transferId = $id;

        Flux::toast(
            heading: match (true) {
                $send => 'Transferencia enviada',
                $newRequest => 'Solicitud enviada',
                default => 'Borrador guardado',
            },
            text: $send ? 'El stock se descontó del origen.' : 'No se movió inventario.',
            variant: 'success',
        );
        $toShow = $send || $newRequest;
        $this->redirectRoute($toShow ? 'transfers.show' : 'transfers.index', $toShow ? [$id] : [], navigate: true);
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'originId.required' => 'Elige el almacén que surtirá.',
            'originId.not_in' => 'Elige un almacén distinto al tuyo.',
            'originId.exists' => 'El almacén ya no está disponible.',
            'destinationId.required' => 'Elige el almacén de destino.',
            'destinationId.not_in' => 'El destino debe ser distinto del origen.',
            'destinationId.exists' => 'El almacén de destino ya no está disponible.',
            'lines.required' => 'Agrega al menos un producto.',
            'lines.*.product_id.distinct' => 'El producto está repetido.',
            'lines.*.product_id.exists' => 'El producto ya no está disponible.',
            'lines.*.quantity.required' => 'Captura la cantidad.',
            'lines.*.quantity.numeric' => 'La cantidad debe ser un número.',
            'lines.*.quantity.gt' => 'La cantidad debe ser mayor que 0.',
            'lines.*.quantity.max' => 'La cantidad es demasiado grande.',
            'lines.*.quantity.decimal' => 'Usa como máximo 3 decimales.',
            'lines.*.quantity.gte' => 'La cantidad no puede ser negativa.',
        ];
    }

    private function authorizeForm(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission), 403);
        abort_if(auth()->user()->warehouse_id === null, 403, 'Necesitas un almacén asignado para transferir productos.');
    }
}
