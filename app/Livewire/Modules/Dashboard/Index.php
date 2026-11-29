<?php

namespace App\Livewire\Modules\Dashboard;

use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\Sale;
use App\Models\User;
use Carbon\CarbonInterface;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

class Index extends Component
{
    public string $dateFrom = '';

    public string $dateTo = '';

    public int|string|null $cashRegisterId = null;

    public string $openingAmount = '0.00';

    public string $countedCash = '';

    public bool $openCashModal = false;

    public bool $closeCashModal = false;

    public function mount(): void
    {
        $this->resetDateRange();

        $warehouseId = $this->warehouseId();

        if ($warehouseId === null) {
            return;
        }

        $openSession = CashSession::query()
            ->where('status', 'open')
            ->whereHas('cashRegister', fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->latest('opened_at')
            ->first();

        $this->cashRegisterId = $openSession->cash_register_id
            ?? CashRegister::query()
                ->where('warehouse_id', $warehouseId)
                ->where('is_active', true)
                ->orderBy('name')
                ->value('id');
    }

    public function updatedDateFrom(): void
    {
        $this->resetValidation(['dateFrom', 'dateTo']);
    }

    public function updatedDateTo(): void
    {
        $this->resetValidation(['dateFrom', 'dateTo']);
    }

    public function applyDateRange(): void
    {
        $this->validateDateRange();
    }

    public function resetDateRange(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->endOfMonth()->toDateString();
        $this->resetValidation(['dateFrom', 'dateTo']);
    }

    public function showOpenCashModal(): void
    {
        $this->resetValidation(['cashRegisterId', 'openingAmount']);
        $this->openingAmount = '0.00';
        $this->openCashModal = true;
    }

    public function showCloseCashModal(): void
    {
        $this->resetValidation(['countedCash']);
        $this->countedCash = '';
        $this->closeCashModal = true;
    }

    public function openCash(): void
    {
        $warehouseId = $this->warehouseId();

        if ($warehouseId === null) {
            throw ValidationException::withMessages([
                'cashRegisterId' => 'Tu usuario no tiene un almacén asignado.',
            ]);
        }

        $validated = $this->validate([
            'cashRegisterId' => ['required', 'integer'],
            'openingAmount' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ], [
            'cashRegisterId.required' => 'Selecciona una caja.',
            'openingAmount.required' => 'Ingresa el fondo inicial.',
        ]);

        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        DB::transaction(function () use ($validated, $user, $warehouseId): void {
            $cashRegister = CashRegister::query()
                ->whereKey($validated['cashRegisterId'])
                ->where('warehouse_id', $warehouseId)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($cashRegister === null) {
                throw ValidationException::withMessages([
                    'cashRegisterId' => 'La caja seleccionada no está disponible en tu almacén.',
                ]);
            }

            $hasOpenSession = CashSession::query()
                ->where('cash_register_id', $cashRegister->id)
                ->where('status', 'open')
                ->exists();

            if ($hasOpenSession) {
                throw ValidationException::withMessages([
                    'cashRegisterId' => 'Esta caja ya tiene una sesión abierta.',
                ]);
            }

            $hasSessionToday = CashSession::query()
                ->where('cash_register_id', $cashRegister->id)
                ->whereDate('business_date', today())
                ->exists();

            if ($hasSessionToday) {
                throw ValidationException::withMessages([
                    'cashRegisterId' => 'Esta caja ya tuvo una sesión durante el día de hoy.',
                ]);
            }

            CashSession::create([
                'cash_register_id' => $cashRegister->id,
                'business_date' => today(),
                'opened_by' => $user->id,
                'opened_at' => now(),
                'opening_amount' => round((float) $validated['openingAmount'], 2),
                'status' => 'open',
            ]);
        }, 3);

        $this->openCashModal = false;
        $this->openingAmount = '0.00';

        Flux::toast(
            heading: 'Caja abierta',
            text: 'La sesión de caja quedó disponible para las operaciones del almacén.',
            variant: 'success',
        );
    }

    public function closeCash(): void
    {
        $warehouseId = $this->warehouseId();

        if ($warehouseId === null) {
            throw ValidationException::withMessages([
                'countedCash' => 'Tu usuario no tiene un almacén asignado.',
            ]);
        }

        $validated = $this->validate([
            'countedCash' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ], [
            'countedCash.required' => 'Ingresa el efectivo contado.',
        ]);

        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        DB::transaction(function () use ($validated, $user, $warehouseId): void {
            $cashSession = CashSession::query()
                ->where('cash_register_id', $this->cashRegisterId)
                ->where('status', 'open')
                ->whereHas('cashRegister', fn ($query) => $query->where('warehouse_id', $warehouseId))
                ->lockForUpdate()
                ->first();

            if ($cashSession === null) {
                throw ValidationException::withMessages([
                    'countedCash' => 'No hay una sesión abierta para la caja seleccionada.',
                ]);
            }

            $expectedCash = $this->expectedCash($cashSession);
            $countedCash = round((float) $validated['countedCash'], 2);

            $cashSession->update([
                'status' => 'closed',
                'closed_by' => $user->id,
                'closed_at' => now(),
                'expected_cash' => $expectedCash,
                'counted_cash' => $countedCash,
                'cash_difference' => round($countedCash - $expectedCash, 2),
            ]);
        }, 3);

        $this->closeCashModal = false;
        $this->countedCash = '';

        Flux::toast(
            heading: 'Caja cerrada',
            text: 'El arqueo y la diferencia quedaron registrados correctamente.',
            variant: 'success',
        );
    }

    public function render(): View
    {
        $warehouseId = $this->warehouseId();
        [$dateFrom, $dateTo] = $this->resolvedDateRange();

        $rangeSummary = ['sales_total' => 0.0, 'sales_count' => 0, 'average_ticket' => 0.0];
        $monthSummary = ['sales_total' => 0.0, 'sales_count' => 0, 'average_ticket' => 0.0];
        $dailySales = collect();
        $cashRegisters = collect();
        $openCashSession = null;
        $expectedCash = 0.0;

        if ($warehouseId !== null) {
            $rangeSummary = $this->salesSummary($warehouseId, $dateFrom, $dateTo);
            $monthSummary = $this->salesSummary(
                $warehouseId,
                now()->startOfMonth()->startOfDay(),
                now()->endOfMonth()->endOfDay(),
            );

            $dailySales = Sale::query()
                ->where('warehouse_id', $warehouseId)
                ->where('status', Sale::STATUS_COMPLETED)
                ->whereBetween('date', [$dateFrom, $dateTo])
                ->selectRaw('DATE(date) as sale_date, COUNT(*) as sales_count, COALESCE(SUM(total), 0) as sales_total')
                ->groupByRaw('DATE(date)')
                ->orderByDesc('sale_date')
                ->get();

            $cashRegisters = CashRegister::query()
                ->where('warehouse_id', $warehouseId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code']);

            $openCashSession = CashSession::query()
                ->with('cashRegister:id,name,code')
                ->where('cash_register_id', $this->cashRegisterId)
                ->where('status', 'open')
                ->whereHas('cashRegister', fn ($query) => $query->where('warehouse_id', $warehouseId))
                ->first();

            if ($openCashSession !== null) {
                $expectedCash = $this->expectedCash($openCashSession);
            }
        }

        return view('livewire.modules.dashboard.index', compact(
            'cashRegisters',
            'dailySales',
            'expectedCash',
            'monthSummary',
            'openCashSession',
            'rangeSummary',
            'warehouseId',
        ));
    }

    private function validateDateRange(): void
    {
        $this->validate([
            'dateFrom' => ['required', 'date_format:Y-m-d', 'before_or_equal:dateTo'],
            'dateTo' => ['required', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
        ], [
            'dateFrom.before_or_equal' => 'La fecha inicial debe ser anterior o igual a la fecha final.',
            'dateTo.after_or_equal' => 'La fecha final debe ser posterior o igual a la fecha inicial.',
        ]);
    }

    /** @return array{0: CarbonInterface, 1: CarbonInterface} */
    private function resolvedDateRange(): array
    {
        try {
            $dateFrom = Carbon::createFromFormat('Y-m-d', $this->dateFrom)->startOfDay();
            $dateTo = Carbon::createFromFormat('Y-m-d', $this->dateTo)->endOfDay();

            if ($dateFrom->greaterThan($dateTo)) {
                throw new \InvalidArgumentException('Invalid date range.');
            }

            return [$dateFrom, $dateTo];
        } catch (Throwable) {
            return [now()->startOfMonth()->startOfDay(), now()->endOfMonth()->endOfDay()];
        }
    }

    /** @return array{sales_total: float, sales_count: int, average_ticket: float} */
    private function salesSummary(int $warehouseId, CarbonInterface $dateFrom, CarbonInterface $dateTo): array
    {
        $query = Sale::query()
            ->where('warehouse_id', $warehouseId)
            ->where('status', Sale::STATUS_COMPLETED)
            ->whereBetween('date', [$dateFrom, $dateTo]);

        $salesTotal = round((float) (clone $query)->sum('total'), 2);
        $salesCount = (clone $query)->count();

        return [
            'sales_total' => $salesTotal,
            'sales_count' => $salesCount,
            'average_ticket' => $salesCount > 0 ? round($salesTotal / $salesCount, 2) : 0.0,
        ];
    }

    private function expectedCash(CashSession $cashSession): float
    {
        $movementBalance = CashMovement::query()
            ->where('cash_session_id', $cashSession->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN amount WHEN direction = 'out' THEN -amount ELSE 0 END), 0) as balance")
            ->value('balance');

        return round((float) $cashSession->opening_amount + (float) $movementBalance, 2);
    }

    private function warehouseId(): ?int
    {
        $warehouseId = Auth::user()?->warehouse_id;

        return $warehouseId === null ? null : (int) $warehouseId;
    }
}
