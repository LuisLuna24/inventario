<?php

namespace App\Livewire\Modules\Dashboard;

use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\Sale;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Throwable;

class Index extends Component
{
    public string $dateFrom = '';

    public string $dateTo = '';

    public int|string|null $cashRegisterId = null;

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
        return app(\App\Services\Cash\CashSessionSummary::class)->expected($cashSession);
    }

    private function warehouseId(): ?int
    {
        $warehouseId = Auth::user()?->warehouse_id;

        return $warehouseId === null ? null : (int) $warehouseId;
    }
}
