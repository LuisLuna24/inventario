<?php

namespace App\Livewire\Modules\CashRegisters;

use App\Models\CashRegister;
use App\Models\User;
use App\Services\Cash\AuthorizeCashMovement;
use App\Services\Cash\CashSessionSummary;
use App\Services\Cash\CloseCashSession;
use App\Services\Cash\OpenCashSession;
use App\Services\Cash\RecordManualCashMovement;
use Flux\Flux;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Sessions extends Component
{
    use WithPagination;

    public CashRegister $cashRegister;
    public string $filterStatus = '';
    public string $filterDate = '';
    public string $openingAmount = '0';
    public string $direction = 'in';
    public string $amount = '';
    public string $reason = '';
    public string $notes = '';
    public array $counts = [];

    public function mount(CashRegister $cashRegister): void
    {
        abort_unless((int) $cashRegister->warehouse_id === (int) Auth::user()?->warehouse_id, 404);
        $this->cashRegister = $cashRegister;
        foreach (CloseCashSession::DENOMINATIONS as $value) {
            $this->counts[str_replace('.', '_', (string) $value)] = 0;
        }
    }

    private function operator(string $permission): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can($permission), 403);
        abort_unless((int) $this->cashRegister->warehouse_id === (int) $user->warehouse_id, 404);

        return $user;
    }

    public function open(OpenCashSession $service): void
    {
        $user = $this->operator('cash.sessions.open');
        $data = $this->validate(['openingAmount' => 'required|numeric|min:0|decimal:0,2']);
        try {
            $service->handle($this->cashRegister->id, $user, (float) $data['openingAmount']);
        } catch (DomainException $exception) {
            $this->addError('openingAmount', $exception->getMessage());
            return;
        }
        $this->openingAmount = '0';
        $this->resetPage();
        Flux::toast(text: 'Turno abierto.', variant: 'success');
    }

    public function close(int $sessionId, CloseCashSession $service): void
    {
        $user = $this->operator('cash.sessions.close');
        $this->validate(['counts' => 'required|array|min:1', 'counts.*' => 'required|integer|min:0', 'notes' => 'nullable|string|max:2000']);
        try {
            $counts = [];
            foreach ($this->counts as $denomination => $quantity) {
                $counts[str_replace('_', '.', (string) $denomination)] = $quantity;
            }
            $service->handle($sessionId, $user, $counts, $this->notes);
        } catch (DomainException $exception) {
            $this->addError('counts', $exception->getMessage());
            return;
        }
        $this->notes = '';
        Flux::toast(text: 'Arqueo y cierre guardados.', variant: 'success');
    }

    public function record(int $sessionId, RecordManualCashMovement $service): void
    {
        $user = $this->operator('cash.movements.create');
        $data = $this->validate([
            'direction' => 'required|in:in,out', 'amount' => 'required|numeric|gt:0|decimal:0,2',
            'reason' => 'required|string|max:255',
        ]);
        try {
            $service->handle($sessionId, $user, $data['direction'], (float) $data['amount'], $data['reason']);
        } catch (DomainException $exception) {
            $this->addError('amount', $exception->getMessage());
            return;
        }
        $this->reset(['amount', 'reason']);
        Flux::toast(text: 'Movimiento pendiente de autorización.', variant: 'success');
    }

    public function decide(int $movementId, bool $approve, AuthorizeCashMovement $service): void
    {
        try {
            $service->handle($movementId, $this->operator('cash.movements.authorize'), $approve);
        } catch (DomainException $exception) {
            Flux::toast(text: $exception->getMessage(), variant: 'warning');
            return;
        }
        Flux::toast(text: $approve ? 'Movimiento aprobado.' : 'Movimiento rechazado.', variant: 'success');
    }

    public function updatedFilterStatus(): void { $this->resetPage(); }
    public function updatedFilterDate(): void { $this->resetPage(); }

    public function render()
    {
        $this->operator('cash.sessions.view');
        $sessions = $this->cashRegister->cashSessions()->with(['cashCounts', 'cashMovements.createdBy', 'cashMovements.authorizedBy', 'openedBy', 'closedBy'])
            ->when($this->filterStatus !== '', fn ($query) => $query->where('status', $this->filterStatus))
            ->when($this->filterDate !== '', fn ($query) => $query->whereDate('business_date', $this->filterDate))
            ->orderByDesc('opened_at')->orderByDesc('id')->paginate(10);
        $summary = app(CashSessionSummary::class);
        return view('livewire.modules.cash-registers.sessions', compact('sessions', 'summary'));
    }
}
