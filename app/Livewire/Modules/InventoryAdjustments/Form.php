<?php

namespace App\Livewire\Modules\InventoryAdjustments;

use App\Models\Category;
use App\Models\InventoryAdjustment;
use App\Models\InventoryAdjustmentType;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\User;
use App\Services\Inventory\ApplyInventoryAdjustment;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class Form extends Component
{
    use WithPagination;

    public int|string|null $warehouseId = null;

    public ?string $adjustmentType = InventoryAdjustment::TYPE_COUNT;

    public ?string $direction = 'count';

    public string $reason = '';

    public string $productSearch = '';

    public int|string|null $categoryId = null;

    /** @var array<int, array<string, mixed>> */
    public array $lines = [];

    public function mount(): void
    {
        $this->warehouseId = Auth::user()?->warehouse_id;

        abort_if($this->warehouseId === null, 403, 'Necesitas un almacén asignado para registrar ajustes.');
        if (! array_key_exists((string) $this->adjustmentType, InventoryAdjustment::typeOptionsForDirection((string) $this->direction))) {
            foreach (InventoryAdjustment::directionOptions() as $direction => $label) {
                $firstType = array_key_first(InventoryAdjustment::typeOptionsForDirection($direction));
                if ($firstType !== null) {
                    $this->direction = $direction;
                    $this->adjustmentType = $firstType;
                    break;
                }
            }
        }
    }

    public function updatedProductSearch(): void
    {
        $this->resetPage('productsPage');
    }

    public function updatedCategoryId(): void
    {
        $this->resetPage('productsPage');
    }

    public function updatedAdjustmentType(): void
    {
        foreach ($this->lines as $index => $line) {
            $before = (float) ($line['quantity_before'] ?? 0);
            $this->lines[$index]['quantity_after'] = (string) round($this->suggestedQuantity($before), 3);
        }
    }

    public function updatedDirection(): void
    {
        if (blank($this->direction)) {
            $this->direction = null;
            $this->adjustmentType = null;
            $this->resetValidation();
            $this->updatedAdjustmentType();

            return;
        }

        $this->adjustmentType = array_key_first(InventoryAdjustment::typeOptionsForDirection($this->direction)) ?? null;
        $this->resetValidation();
        $this->updatedAdjustmentType();
    }

    public function selectProduct(int $productId): void
    {
        $existingIndex = collect($this->lines)->search(
            fn(array $line): bool => (int) ($line['product_id'] ?? 0) === $productId,
        );

        if ($existingIndex !== false) {
            return;
        }

        $product = Product::query()
            ->whereKey($productId)
            ->where('is_active', true)
            ->firstOrFail();
        $balance = StockBalance::query()
            ->where('warehouse_id', $this->warehouseId)
            ->where('product_id', $product->id)
            ->first();
        $before = $balance instanceof StockBalance ? round((float) $balance->physical_quantity, 3) : 0.0;
        $after = $this->suggestedQuantity($before);

        $this->lines[] = [
            'product_id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku ?: ($product->barcode ?: '#' . $product->id),
            'quantity_before' => (string) $before,
            'quantity_after' => (string) round($after, 3),
            'unit_cost' => (string) $product->cost,
            'reserved_quantity' => (string) ($balance instanceof StockBalance ? $balance->reserved_quantity : 0),
        ];
    }

    public function removeLine(int $index): void
    {
        if (! array_key_exists($index, $this->lines)) {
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

    public function saveAndApply(): void
    {
        $this->persist(true);
    }

    public function render(): View
    {
        $search = trim($this->productSearch);
        $warehouseId = (int) $this->warehouseId;
        $user = Auth::user();
        $user?->loadMissing('warehouse:id,name');

        $catalogProducts = Product::query()
            ->select(['id', 'name', 'sku', 'barcode', 'min_stock', 'cost'])
            ->where('is_active', true)
            ->withSum(['stockBalances as physical_stock' => fn($query) => $query->where('warehouse_id', $warehouseId)], 'physical_quantity')
            ->withSum(['stockBalances as reserved_stock' => fn($query) => $query->where('warehouse_id', $warehouseId)], 'reserved_quantity')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->when($this->categoryId !== null && $this->categoryId !== '', fn($query) => $query->where('category_id', $this->categoryId))
            ->orderBy('name')
            ->paginate(16, ['*'], 'productsPage');

        $activeTypes = InventoryAdjustmentType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['code', 'direction', 'name']);

        $typeOptionsByDirection = $activeTypes
            ->groupBy('direction')
            ->map(fn($types): array => $types->map(fn(InventoryAdjustmentType $type): array => [
                'code' => $type->code,
                'name' => $type->name,
            ])->values()->all())
            ->all();

        $typeOptions = filled($this->direction)
            ? $activeTypes->where('direction', $this->direction)->pluck('name', 'code')->all()
            : [];

        return view('livewire.modules.inventory-adjustments.form', [
            'catalogProducts' => $catalogProducts,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'warehouse' => $user?->warehouse,
            'directionOptions' => InventoryAdjustment::directionOptions(),
            'typeOptions' => $typeOptions,
            'typeOptionsByDirection' => $typeOptionsByDirection,
            'summary' => $this->summary(),
        ]);
    }

    private function persist(bool $apply): void
    {
        $validated = $this->validate([
            'warehouseId' => ['required', 'integer'],
            'direction' => ['required', Rule::in(array_keys(InventoryAdjustment::directionOptions()))],
            'adjustmentType' => ['required', Rule::in(array_keys(InventoryAdjustment::typeOptionsForDirection((string) $this->direction)))],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'lines.*.quantity_after' => ['required', 'numeric', 'min:0', 'decimal:0,3'],
        ], [
            'lines.required' => 'Agrega al menos un producto al ajuste.',
            'lines.min' => 'Agrega al menos un producto al ajuste.',
            'lines.*.quantity_after.required' => 'Captura la nueva cantidad.',
            'lines.*.quantity_after.min' => 'La nueva cantidad no puede ser negativa.',
            'reason.min' => 'Describe el motivo con al menos 5 caracteres.',
        ]);

        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        abort_unless((int) $validated['warehouseId'] === (int) $user->warehouse_id, 403);
        $adjustment = null;

        try {
            $adjustment = DB::transaction(function () use ($validated, $user): InventoryAdjustment {
                $adjustment = InventoryAdjustment::create([
                    'warehouse_id' => $user->warehouse_id,
                    'adjustment_type' => $validated['adjustmentType'],
                    'reason' => $validated['reason'],
                    'status' => InventoryAdjustment::STATUS_PENDING,
                    'created_by' => $user->id,
                ]);

                /** @var list<array{product_id: int|string, quantity_after: numeric-string|int|float}> $validatedLines */
                $validatedLines = $validated['lines'];
                $productIds = array_values(array_unique(array_map(
                    fn(array $line): int => (int) $line['product_id'],
                    $validatedLines,
                )));

                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('id');

                $balances = StockBalance::query()
                    ->where('warehouse_id', $user->warehouse_id)
                    ->whereIn('product_id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('product_id');

                $typeDirection = InventoryAdjustmentType::query()
                    ->where('code', $validated['adjustmentType'])
                    ->value('direction');

                $itemsToCreate = [];

                foreach ($validated['lines'] as $index => $line) {
                    $product = $products->get((int) $line['product_id']);

                    if ($product === null) {
                        throw ValidationException::withMessages(["lines.{$index}.product_id" => 'El producto ya no está disponible.']);
                    }

                    $balance = $balances->get($product->id);
                    $before = $balance instanceof StockBalance ? round((float) $balance->physical_quantity, 3) : 0.0;
                    $after = round((float) $line['quantity_after'], 3);
                    $difference = round($after - $before, 3);

                    $reserved = $balance instanceof StockBalance ? (float) $balance->reserved_quantity : 0.0;
                    $this->validateLine($index, $product, $typeDirection, $difference, $after, $reserved);

                    $itemsToCreate[] = [
                        'product_id' => $product->id,
                        'quantity_before' => $before,
                        'quantity_after' => $after,
                        'quantity_difference' => $difference,
                        'unit_cost' => $product->cost,
                    ];
                }

                $adjustment->items()->createMany($itemsToCreate);

                return $adjustment;
            }, 3);

            if ($apply) {
                app(ApplyInventoryAdjustment::class)->handle($adjustment, $user);
            }

            Flux::toast(
                heading: $apply ? 'Ajuste aplicado' : 'Ajuste pendiente',
                text: $apply
                    ? 'El saldo y el kardex se actualizaron correctamente.'
                    : 'El ajuste se guardó sin modificar existencias.',
                variant: 'success',
            );
            $this->redirectRoute($apply ? 'inventory-adjustments.show' : 'inventory-adjustments.index', $apply ? [$adjustment] : [], navigate: true);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(
                heading: 'No se pudo guardar el ajuste',
                text: $exception instanceof DomainException ? $exception->getMessage() : 'Ocurrió un error al guardar el ajuste.',
                variant: 'warning',
            );
        }
    }

    private function validateLine(int $index, Product $product, ?string $direction, float $difference, float $after, float $reserved): void
    {
        if ($difference === 0.0) {
            throw ValidationException::withMessages(["lines.{$index}.quantity_after" => "{$product->name} no tiene diferencia de inventario."]);
        }

        if ($direction === 'entry' && $difference < 0) {
            throw ValidationException::withMessages(["lines.{$index}.quantity_after" => 'En una entrada, la nueva cantidad debe ser mayor que la actual.']);
        }

        if ($direction === 'exit' && $difference > 0) {
            throw ValidationException::withMessages(["lines.{$index}.quantity_after" => 'En una salida, la nueva cantidad debe ser menor que la actual.']);
        }

        if ($after < round($reserved, 3)) {
            throw ValidationException::withMessages(["lines.{$index}.quantity_after" => 'La cantidad física no puede quedar por debajo de la cantidad reservada.']);
        }
    }

    private function suggestedQuantity(float $before): float
    {
        return match ($this->direction) {
            'entry' => $before + 1,
            'exit' => max($before - 1, 0),
            default => $before,
        };
    }

    /** @return array{products: int, entries: float, exits: float, impact: float} */
    private function summary(): array
    {
        $entries = 0.0;
        $exits = 0.0;
        $impact = 0.0;

        foreach ($this->lines as $line) {
            $before = is_numeric($line['quantity_before'] ?? null) ? (float) $line['quantity_before'] : 0;
            $after = is_numeric($line['quantity_after'] ?? null) ? (float) $line['quantity_after'] : 0;
            $cost = is_numeric($line['unit_cost'] ?? null) ? (float) $line['unit_cost'] : 0;
            $difference = round($after - $before, 3);
            $entries += max($difference, 0);
            $exits += abs(min($difference, 0));
            $impact += abs($difference * $cost);
        }

        return [
            'products' => count($this->lines),
            'entries' => round($entries, 3),
            'exits' => round($exits, 3),
            'impact' => round($impact, 2),
        ];
    }
}
