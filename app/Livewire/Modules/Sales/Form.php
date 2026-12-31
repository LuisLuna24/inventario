<?php

namespace App\Livewire\Modules\Sales;

use App\Livewire\Concerns\FiltersCatalogBySearch;
use App\Models\CashMovement;
use App\Models\CashSession;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Sale;
use App\Models\StockBalance;
use App\Models\User;
use App\Services\Cash\CashAudit;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Form extends Component
{
    use FiltersCatalogBySearch;
    use WithPagination;

    #[Locked]
    public string $submissionToken = '';

    public int|string|null $customerId = null;

    public int|string|null $quoteId = null;

    public string $observation = '';

    public int|string|null $cashSessionId = null;

    public int|string|null $categoryId = null;

    public array $lines = [];

    public array $payments = [['payment_method_id' => '', 'amount' => '', 'reference' => '', 'cash_received' => '']];

    public string $subtotal = '0.00';

    public string $taxTotal = '0.00';

    public string $total = '0.00';

    public function mount(?Quote $quote = null): void
    {
        abort_unless(Auth::user()?->warehouse_id, 403, 'Tu usuario no tiene un almacén asignado.');
        $this->submissionToken = (string) Str::uuid();
        $openSessions = CashSession::query()->where('status', 'open')->where('responsible_user_id', Auth::id())
            ->whereHas('cashRegister', fn ($query) => $query->where('warehouse_id', Auth::user()->warehouse_id))
            ->pluck('id');
        if ($openSessions->count() === 1) {
            $this->cashSessionId = $openSessions->first();
        }
        if ($quote === null) {
            return;
        }
        abort_if($quote->status !== Quote::STATUS_PENDING || $quote->isExpired(), 409, 'El presupuesto no está vigente.');
        $quote->load('items.product');
        $this->quoteId = $quote->id;
        $this->customerId = $quote->customer_id;
        $this->lines = $this->mapQuoteLines($quote);
        $this->recalculate();
    }

    public function selectProduct(int $id): void
    {
        foreach ($this->lines as $i => $line) {
            if ((int) $line['product_id'] === $id) {
                $this->lines[$i]['quantity'] = (string) ((float) $line['quantity'] + 1);
                $this->recalculate();

                return;
            }
        }
        $product = Product::query()->where('is_active', true)->findOrFail($id);
        $price = $this->quotedPrices()[$product->id] ?? $product->price;
        $this->lines[] = ['product_id' => $product->id, 'name' => $product->name, 'quantity' => '1', 'unit_price' => (string) $price, 'apply_iva' => (bool) $product->apply_iva];
        $this->recalculate();
    }

    public function updatedLines(): void
    {
        $this->recalculate();
    }

    public function updatedQuoteId(int|string|null $value): void
    {
        if ($value === null || $value === '') {
            $this->lines = [];
            $this->recalculate();
            $this->dispatch('pos-lines-synced', lines: $this->lines);

            return;
        }
        $quote = Quote::query()->with('items.product')->where('warehouse_id', Auth::user()->warehouse_id)->where('status', Quote::STATUS_PENDING)->findOrFail($value);
        abort_if($quote->isExpired(), 409, 'El presupuesto ya venció.');
        $this->customerId = $quote->customer_id;
        $this->lines = $this->mapQuoteLines($quote);
        $this->recalculate();
        $this->dispatch('pos-lines-synced', lines: $this->lines);
    }

    public function updatedCategoryId(): void
    {
        $this->resetPage('productsPage');
    }

    public function updatedPayments(): void
    {
        $this->syncPaymentAmounts();
    }

    public function incrementLine(int $index): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }

        $current = is_numeric($this->lines[$index]['quantity'] ?? null) ? (float) $this->lines[$index]['quantity'] : 0;
        $this->lines[$index]['quantity'] = (string) ($current + 1);
        $this->recalculate();
    }

    public function decrementLine(int $index): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }

        $current = is_numeric($this->lines[$index]['quantity'] ?? null) ? (float) $this->lines[$index]['quantity'] : 0;
        $next = $current - 1;

        if ($next <= 0) {
            $this->removeLine($index);

            return;
        }

        $this->lines[$index]['quantity'] = (string) $next;
        $this->recalculate();
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        $this->recalculate();
    }

    public function addPaymentMethod(): void
    {
        if (count($this->payments) < 2) {
            $this->payments[] = ['payment_method_id' => '', 'amount' => '', 'reference' => '', 'cash_received' => ''];
            $this->syncPaymentAmounts();
        }
    }

    public function removePaymentMethod(int $index): void
    {
        if (count($this->payments) > 1) {
            unset($this->payments[$index]);
            $this->payments = array_values($this->payments);
            $this->syncPaymentAmounts();
        }
    }

    public function submit(): void
    {
        abort_unless(auth()->user()?->can('sales.create'), 403);
        $data = $this->validate([
            'customerId' => ['nullable', 'integer', 'exists:customers,id'], 'quoteId' => ['nullable', 'integer', 'exists:quotes,id'],
            'observation' => ['nullable', 'string', 'max:2000'], 'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'], 'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'payments' => ['required', 'array', 'min:1', 'max:2'], 'payments.*.payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'payments.*.amount' => ['required', 'numeric', 'gt:0'], 'payments.*.reference' => ['nullable', 'string', 'max:100'],
            'payments.*.cash_received' => ['nullable', 'numeric', 'min:0'],
        ], [
            'lines.required' => 'Agrega al menos un producto.',
            'lines.min' => 'Agrega al menos un producto.',
            'lines.*.quantity.required' => 'Indica la cantidad de cada producto.',
            'lines.*.quantity.integer' => 'Las cantidades deben ser números enteros.',
            'lines.*.quantity.min' => 'La cantidad mínima es 1.',
            'payments.*.payment_method_id.required' => 'Selecciona un método de pago.',
            'payments.*.amount.required' => 'Captura el importe de cada pago.',
            'payments.*.amount.numeric' => 'El importe debe ser un número.',
            'payments.*.amount.gt' => 'El importe de cada pago debe ser mayor que cero.',
            'payments.*.reference.max' => 'La referencia no puede pasar de 100 caracteres.',
            'payments.*.cash_received.numeric' => 'El efectivo recibido debe ser un número.',
            'payments.*.cash_received.min' => 'El efectivo recibido no puede ser negativo.',
            'observation.max' => 'Las observaciones no pueden pasar de 2000 caracteres.',
        ]);
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $submissionKey = 'sale-submission:'.$this->submissionToken;
        if (! Cache::add($submissionKey, true, now()->addDay())) {
            throw ValidationException::withMessages(['payments' => 'Esta venta ya se registró o está en proceso. Revisa la lista de ventas.']);
        }

        try {
            $this->storeSale($data, $user);
        } catch (\Throwable $e) {
            Cache::forget($submissionKey);

            throw $e;
        }

        Flux::toast(heading: 'Venta registrada', text: 'Se actualizó el inventario y se registró el pago.', variant: 'success');
        $this->redirectRoute('sales.index', navigate: true);
    }

    /** @param array<string, mixed> $data */
    private function storeSale(array $data, User $user): void
    {
        DB::transaction(function () use ($data, $user): void {
            $quote = null;
            if (! empty($data['quoteId'])) {
                $quote = Quote::query()->lockForUpdate()->with('items')->findOrFail($data['quoteId']);
                if ($quote->status !== Quote::STATUS_PENDING || $quote->isExpired() || (int) $quote->warehouse_id !== (int) $user->warehouse_id) {
                    throw ValidationException::withMessages(['quoteId' => 'El presupuesto no está vigente o no pertenece a tu almacén.']);
                }
                if ($quote->sales()->exists()) {
                    throw ValidationException::withMessages(['quoteId' => 'El presupuesto ya fue convertido en venta.']);
                }
            }
            $session = $this->cashSessionId
                ? CashSession::query()->whereKey($this->cashSessionId)->where('status', 'open')
                    ->whereHas('cashRegister', fn ($q) => $q->where('warehouse_id', $user->warehouse_id))
                    ->where('responsible_user_id', $user->id)
                    ->lockForUpdate()->first()
                : null;
            $products = Product::query()->whereIn('id', collect($data['lines'])->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');
            $subtotal = $tax = $total = 0.0;
            $prepared = [];
            $quotedPrices = $quote?->items->pluck('unit_price', 'product_id');
            foreach ($data['lines'] as $line) {
                $product = $products->get((int) $line['product_id']);
                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages(['lines' => 'Uno de los productos ya no está disponible.']);
                }
                $quantity = round((float) $line['quantity'], 3);
                $unitPrice = (float) ($quotedPrices[$product->id] ?? $product->price);
                $lineTotal = round($quantity * $unitPrice, 2);
                $lineTax = $product->apply_iva ? round($lineTotal * 16 / 116, 2) : 0;
                $available = StockBalance::query()->where('warehouse_id', $user->warehouse_id)->where('product_id', $product->id)->lockForUpdate()->first();
                $stock = $available ? (float) $available->physical_quantity - (float) $available->reserved_quantity : 0;
                if ($stock < $quantity) {
                    throw ValidationException::withMessages(['lines' => 'Existencias insuficientes para '.$product->name.'. Disponible: '.number_format(max($stock, 0), 3).'.']);
                }
                $total += $lineTotal;
                $tax += $lineTax;
                $subtotal += $lineTotal - $lineTax;
                $prepared[] = ['product' => $product, 'quantity' => $quantity, 'unit_price' => $unitPrice, 'line_total' => $lineTotal, 'line_tax' => $lineTax];
            }
            $paymentTotal = round((float) collect($data['payments'])->sum('amount'), 2);
            if ($paymentTotal !== round($total, 2)) {
                throw ValidationException::withMessages(['payments' => 'La suma de los pagos debe ser igual al total de la venta.']);
            }
            $methods = PaymentMethod::query()
                ->whereIn('id', collect($data['payments'])->pluck('payment_method_id'))
                ->where('is_active', true)
                ->get()
                ->keyBy('id');
            if ($methods->count() !== count($data['payments'])) {
                throw ValidationException::withMessages(['payments' => 'Selecciona métodos de pago activos y distintos.']);
            }
            if (collect($data['payments'])->pluck('payment_method_id')->unique()->count() !== count($data['payments'])) {
                throw ValidationException::withMessages(['payments' => 'Usa métodos de pago diferentes.']);
            }
            if ($methods->contains(fn (PaymentMethod $method): bool => $method->is_cash) && $session === null) {
                throw ValidationException::withMessages(['cashSessionId' => 'Selecciona una sesión abierta de tu almacén para recibir efectivo.']);
            }
            if ($methods->contains(fn (PaymentMethod $method): bool => $method->is_cash) && ! $user->can('sell', $session)) {
                throw ValidationException::withMessages(['cashSessionId' => 'No eres responsable del turno seleccionado.']);
            }
            foreach ($data['payments'] as $index => $paymentData) {
                $method = $methods->get((int) $paymentData['payment_method_id']);

                if (! $method?->is_cash) {
                    continue;
                }

                if ($paymentData['cash_received'] === null || $paymentData['cash_received'] === '') {
                    throw ValidationException::withMessages(["payments.$index.cash_received" => 'Ingresa el efectivo recibido.']);
                }

                if (round((float) $paymentData['cash_received'], 2) < round((float) $paymentData['amount'], 2)) {
                    throw ValidationException::withMessages(["payments.$index.cash_received" => 'El efectivo recibido no cubre el importe del pago.']);
                }
            }

            $sale = Sale::create(['quote_id' => $quote?->id, 'customer_id' => $data['customerId'] ?: $quote?->customer_id, 'warehouse_id' => $user->warehouse_id,
                'cash_session_id' => $session?->id, 'created_by' => $user->id, 'voucher_type' => 'sale', 'serie' => 'VEN'.now()->format('Y'),
                'correlative' => Str::upper(Str::random(16)), 'date' => now(), 'subtotal' => round($subtotal, 2), 'discount_total' => 0,
                'tax_total' => round($tax, 2), 'total' => round($total, 2), 'status' => Sale::STATUS_COMPLETED, 'observation' => $data['observation'] ?: null]);
            foreach ($prepared as $line) {
                $product = $line['product'];
                $balance = StockBalance::query()->where('warehouse_id', $user->warehouse_id)->where('product_id', $product->id)->lockForUpdate()->firstOrFail();
                $quantityBalance = round((float) $balance->physical_quantity - $line['quantity'], 3);
                $balance->update(['physical_quantity' => $quantityBalance]);
                $item = $sale->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => $line['quantity'], 'unit_price' => $line['unit_price'], 'unit_cost' => $product->cost, 'discount_total' => 0, 'tax_total' => $line['line_tax'], 'line_total' => $line['line_total'], 'cost_total' => round($line['quantity'] * (float) $product->cost, 2)]);
                Inventory::create(['warehouse_id' => $user->warehouse_id, 'product_id' => $product->id, 'sale_item_id' => $item->id, 'movement_type' => 'sale', 'detail' => 'Venta '.$sale->serie.'-'.$sale->correlative, 'quantity_in' => 0, 'quantity_out' => $line['quantity'], 'cost_in' => 0, 'cost_out' => $product->cost, 'total_in' => 0, 'total_out' => $item->cost_total, 'quantity_balance' => $quantityBalance, 'cost_balance' => $product->cost, 'total_balance' => round($quantityBalance * (float) $product->cost, 2), 'created_by' => $user->id, 'occurred_at' => now()]);
            }
            foreach ($data['payments'] as $paymentData) {
                $isCash = $methods->get((int) $paymentData['payment_method_id'])->is_cash;
                $payment = $sale->payments()->create(['cash_session_id' => $isCash ? $session?->id : null, 'payment_method_id' => $paymentData['payment_method_id'], 'payment_kind' => 'new_payment', 'amount' => $paymentData['amount'], 'cash_received' => $isCash ? round((float) $paymentData['cash_received'], 2) : null, 'change_amount' => $isCash ? round((float) $paymentData['cash_received'] - (float) $paymentData['amount'], 2) : null, 'received_at' => now(), 'received_by' => $user->id, 'reference' => $paymentData['reference'] ?: null]);
                if ($isCash) {
                    CashMovement::create(['cash_session_id' => $session->id, 'sale_payment_id' => $payment->id, 'direction' => 'in', 'movement_type' => 'sale_payment', 'amount' => $paymentData['amount'], 'approval_status' => 'approved', 'created_by' => $user->id, 'occurred_at' => now(), 'description' => 'Pago de venta '.$sale->serie.'-'.$sale->correlative]);
                    app(CashAudit::class)->record('cash.sale_payment', $session, $user, ['sale_id' => $sale->id, 'payment_id' => $payment->id, 'amount' => $paymentData['amount'], 'cash_received' => $payment->cash_received, 'change' => $payment->change_amount]);
                }
            }
            if ($quote) {
                $quote->update(['status' => Quote::STATUS_CONVERTED]);
            }
            $sale->update(['correlative' => (string) $sale->id]);
        }, 3);
    }

    public function render(): View
    {
        $user = Auth::user();
        $products = $this->catalogPage(Product::query()->where('is_active', true)->withSum(['stockBalances as physical_stock' => fn ($q) => $q->where('warehouse_id', $user->warehouse_id)], 'physical_quantity')->withSum(['stockBalances as reserved_stock' => fn ($q) => $q->where('warehouse_id', $user->warehouse_id)], 'reserved_quantity')
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))->orderBy('name'), ['category_id' => $this->categoryId]);
        $cashSessions = CashSession::query()->with(['cashRegister', 'responsibleUser'])->where('status', 'open')->where('responsible_user_id', $user->id)->whereHas('cashRegister', fn ($q) => $q->where('warehouse_id', $user->warehouse_id))->get();

        $methods = PaymentMethod::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.modules.sales.form', ['products' => $products, 'categories' => Category::query()->orderBy('name')->get(), 'methods' => $methods, 'cashMethodIds' => $methods->where('is_cash', true)->pluck('id')->all(), 'quotes' => Quote::query()->where('warehouse_id', $user->warehouse_id)->where('status', Quote::STATUS_PENDING)->where('expires_at', '>', now())->orderByDesc('date')->get(), 'customers' => Customer::query()->orderBy('name')->get(), 'cashSessions' => $cashSessions, 'quotedPrices' => $this->quotedPrices(), 'hasOpenSession' => $cashSessions->isNotEmpty()]);
    }

    /** @return array{change: string, shortfall: string, sufficient: bool} */
    public function cashStateForPayment(int $index): array
    {
        $payment = $this->payments[$index] ?? [];
        $amount = is_numeric($payment['amount'] ?? null) ? round((float) $payment['amount'], 2) : 0.0;
        $received = is_numeric($payment['cash_received'] ?? null) ? round((float) $payment['cash_received'], 2) : 0.0;

        return [
            'change' => number_format(max($received - $amount, 0), 2, '.', ''),
            'shortfall' => number_format(max($amount - $received, 0), 2, '.', ''),
            'sufficient' => $received >= $amount && $amount > 0,
        ];
    }

    private function recalculate(): void
    {
        $subtotal = $tax = $total = 0.0;
        foreach ($this->lines as $line) {
            $lineTotal = round(max((float) ($line['quantity'] ?? 0), 0) * max((float) ($line['unit_price'] ?? 0), 0), 2);
            $lineTax = ! empty($line['apply_iva']) ? round($lineTotal * 16 / 116, 2) : 0;
            $total += $lineTotal;
            $tax += $lineTax;
            $subtotal += $lineTotal - $lineTax;
        }
        $this->total = number_format($total, 2, '.', '');
        $this->taxTotal = number_format($tax, 2, '.', '');
        $this->subtotal = number_format($subtotal, 2, '.', '');
        $this->syncPaymentAmounts();
    }

    private function syncPaymentAmounts(): void
    {
        if (count($this->payments) === 1) {
            $this->payments[0]['amount'] = $this->total;
        } elseif (count($this->payments) === 2) {
            $first = is_numeric($this->payments[0]['amount'] ?? null) ? (float) $this->payments[0]['amount'] : 0;
            $this->payments[1]['amount'] = number_format(max((float) $this->total - $first, 0), 2, '.', '');
        }
    }

    /** @return array<int, string> Precios del presupuesto elegido, por producto. */
    private function quotedPrices(): array
    {
        if (! $this->quoteId) {
            return [];
        }

        return Quote::query()->where('warehouse_id', Auth::user()->warehouse_id)->find($this->quoteId)
            ?->items()->pluck('unit_price', 'product_id')->all() ?? [];
    }

    /** @return array<int, array<string, mixed>> */
    private function mapQuoteLines(Quote $quote): array
    {
        $warehouseId = Auth::user()->warehouse_id;
        $balances = StockBalance::query()
            ->where('warehouse_id', $warehouseId)
            ->whereIn('product_id', $quote->items->pluck('product_id'))
            ->get()
            ->keyBy('product_id');

        return $quote->items->map(function ($item) use ($balances): array {
            $balance = $balances->get($item->product_id);
            $maxStock = $balance ? floor(max((float) $balance->physical_quantity - (float) $balance->reserved_quantity, 0)) : 0;

            return [
                'product_id' => $item->product_id,
                'name' => $item->product->name,
                'quantity' => (string) (float) $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'apply_iva' => (bool) $item->product->apply_iva,
                'max_stock' => $maxStock,
            ];
        })->values()->all();
    }
}
