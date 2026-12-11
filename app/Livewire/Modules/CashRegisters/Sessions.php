<?php

namespace App\Livewire\Modules\CashRegisters;

use App\Models\CashRegister;
use App\Models\User;
use App\Services\Cash\AssignCashRegister;
use App\Services\Cash\AuthorizeCashMovement;
use App\Services\Cash\CashAccess;
use App\Services\Cash\CashSessionSummary;
use App\Services\Cash\CloseCashSession;
use App\Services\Cash\OpenCashSession;
use App\Services\Cash\RecordManualCashMovement;
use App\Services\Cash\ReviewCashSession;
use DomainException;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Sessions extends Component
{
    use WithPagination;

    public CashRegister $cashRegister;

    public string $filterStatus = '';

    public string $filterDate = '';

    public array $openingCounts = [];


    public string $amount = '';

    public string $reason = '';

    public string $category = 'withdrawal';

    public string $reviewReason = '';

    public ?int $assignmentUserId = null;

    public string $assignmentReason = '';

    public string $notes = '';

    public array $counts = [];

    public function mount(CashRegister $cashRegister): void
    {
        abort_unless((int) $cashRegister->warehouse_id === (int) Auth::user()?->warehouse_id, 404);
        $this->cashRegister = $cashRegister;
        $this->assignmentUserId = $this->cashRegister->assignedUsers->first()?->id;
        $this->assignmentReason = $this->cashRegister->assignedUsers->first()?->pivot->reason;
        foreach (CloseCashSession::DENOMINATIONS as $value) {
            $key = str_replace('.', '_', (string) $value);
            $this->counts[$key] = 0;
            $this->openingCounts[$key] = 0;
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
        $data = $this->validate(['openingCounts' => 'required|array|min:1', 'openingCounts.*' => 'required|integer|min:0']);
        try {
            $service->handle($this->cashRegister->id, $user, $this->denominations($data['openingCounts']));
        } catch (DomainException $exception) {
            $this->addError('openingCounts', $exception->getMessage());

            return;
        }
        $this->openingCounts = array_fill_keys(array_keys($this->openingCounts), 0);
        $this->resetPage();
        Flux::toast(text: 'Turno abierto.', variant: 'success');
    }

    public function close(int $sessionId, CloseCashSession $service): void
    {
        $user = $this->operator('cash.sessions.close');
        $this->validate(['counts' => 'required|array|min:1', 'counts.*' => 'required|integer|min:0', 'notes' => 'nullable|string|max:2000']);
        try {
            $service->handle($sessionId, $user, $this->denominations($this->counts), $this->notes);
        } catch (DomainException $exception) {
            $this->addError('counts', $exception->getMessage());

            return;
        }
        $this->notes = '';
        Flux::toast(text: 'Arqueo y cierre guardados.', variant: 'success');
    }

    private function denominations(array $input): array
    {
        $counts = [];
        foreach ($input as $denomination => $quantity) {
            $counts[str_replace('_', '.', (string) $denomination)] = $quantity;
        }

        return $counts;
    }

    public function assign(AssignCashRegister $service): void
    {
        $operator = $this->operator('cash.registers.assign');
        $this->validate(['assignmentUserId' => 'required|integer|exists:users,id', 'assignmentReason' => 'required|string|max:255']);
        try {
            $service->handle($this->cashRegister, User::findOrFail($this->assignmentUserId), $operator, $this->assignmentReason);
        } catch (DomainException $exception) {
            $this->addError('assignmentUserId', $exception->getMessage());

            return;
        }
        $this->reset(['assignmentUserId', 'assignmentReason']);
        Flux::toast(text: 'Caja asignada.', variant: 'success');
    }

    public function review(int $sessionId, bool $approve, ReviewCashSession $service): void
    {
        $user = $this->operator('cash.differences.approve');
        $this->validate(['reviewReason' => 'required|string|max:2000']);
        try {
            $service->handle($sessionId, $user, $approve, $this->reviewReason);
        } catch (DomainException $exception) {
            $this->addError('reviewReason', $exception->getMessage());

            return;
        }
        $this->reviewReason = '';
        Flux::toast(text: $approve ? 'Cierre aprobado.' : 'Cierre rechazado; incidencia conservada.', variant: 'success');
    }

    public function record(int $sessionId, RecordManualCashMovement $service): void
    {
        $user = $this->operator('cash.movements.create');
        $data = $this->validate([
            'category' => 'required|in:withdrawal,expense,refund,deposit,adjustment,correction',
            'amount' => 'required|numeric|gt:0|decimal:0,2',
            'reason' => 'required|string|max:255',
        ]);
        try {
            $service->handle($sessionId, $user, RecordManualCashMovement::CATEGORIES[$data['category']], (float) $data['amount'], $data['reason'], $data['category']);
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

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatedFilterDate(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->operator('cash.sessions.view');
        $sessions = $this->cashRegister->cashSessions()->with(['cashCounts', 'cashMovements.createdBy', 'cashMovements.authorizedBy', 'openedBy', 'closedBy', 'responsibleUser'])
            ->when($this->filterStatus !== '', fn($query) => $query->where('status', $this->filterStatus))
            ->when($this->filterDate !== '', fn($query) => $query->whereDate('business_date', $this->filterDate))
            ->orderByDesc('opened_at')->orderByDesc('id')->paginate(10);
        $summary = app(CashSessionSummary::class);
        $mayOpen = app(CashAccess::class)->assigned($this->cashRegister, Auth::user()) && ! $this->cashRegister->cashSessions()->where('status', 'open')->exists();
        $assignableUsers = Auth::user()->can('cash.registers.assign') ? User::query()->where('warehouse_id', Auth::user()->warehouse_id)->orderBy('name')->get(['id', 'name']) : collect();

        return view('livewire.modules.cash-registers.sessions', compact('sessions', 'summary', 'mayOpen', 'assignableUsers'));
    }
}
