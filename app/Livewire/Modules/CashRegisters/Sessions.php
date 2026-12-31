<?php

namespace App\Livewire\Modules\CashRegisters;

use App\Models\CashMovement;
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


    public ?string $amount = '';

    public string $reason = '';

    public string $category = 'withdrawal';

    public string $movementDirection = 'out';

    public string $reviewReason = '';

    public ?int $assignmentUserId = null;

    public string $assignmentReason = '';

    public string $notes = '';

    public array $counts = [];

    public bool $openingPreloaded = false;

    public bool $showClose = false;

    public int $closeStep = 1;

    public ?int $closingSessionId = null;

    public bool $confirmZero = false;

    public bool $showCancel = false;

    public ?int $cancelMovementId = null;

    public string $cancelSummary = '';

    public string $cancelReason = '';

    public function mount(CashRegister $cashRegister): void
    {
        abort_unless((int) $cashRegister->warehouse_id === (int) Auth::user()?->warehouse_id, 404);
        $this->cashRegister = $cashRegister;
        $this->assignmentUserId = $this->cashRegister->assignedUsers->first()?->id;
        foreach (CloseCashSession::DENOMINATIONS as $value) {
            $key = str_replace('.', '_', (string) $value);
            $this->counts[$key] = 0;
            $this->openingCounts[$key] = 0;
        }
        $this->preloadOpeningCounts();
    }

    /** Sugiere como fondo el conteo de cierre del último turno ya cerrado de esta caja. */
    private function preloadOpeningCounts(): void
    {
        $last = $this->cashRegister->cashSessions()->where('status', '!=', 'open')->orderByDesc('closed_at')->orderByDesc('id')->first();
        $closing = $last?->cashCounts->where('count_type', 'closing') ?? collect();
        $this->openingPreloaded = $closing->isNotEmpty();
        foreach ($closing as $count) {
            $key = str_replace('.', '_', (string) (float) $count->denomination);
            if (array_key_exists($key, $this->openingCounts)) {
                $this->openingCounts[$key] = (int) $count->quantity;
            }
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
        $this->openingPreloaded = false;
        $this->resetPage();
        Flux::toast(text: 'Turno abierto.', variant: 'success');
    }

    public function startClose(int $sessionId): void
    {
        $this->operator('cash.sessions.close');
        $this->cashRegister->cashSessions()->where('status', 'open')->findOrFail($sessionId);
        $this->resetErrorBag();
        $this->closingSessionId = $sessionId;
        $this->closeStep = 1;
        $this->confirmZero = false;
        $this->showClose = true;
    }

    /** Paso 1 → 2: valida el conteo y exige motivo si hay diferencia. */
    public function reviewClose(): void
    {
        $this->operator('cash.sessions.close');
        $this->validateClose();
        if (! $this->closeBlocked((int) $this->closingSessionId, false)) {
            $this->closeStep = 2;
        }
    }

    private function validateClose(): void
    {
        $this->validate(['counts' => 'required|array|min:1', 'counts.*' => 'required|integer|min:0', 'notes' => 'nullable|string|max:2000']);
    }

    /** Regla de flujo de UI (el servicio no se toca): motivo si hay diferencia y confirmación si se cuenta $0. */
    private function closeBlocked(int $sessionId, bool $checkZero): bool
    {
        $expected = app(CashSessionSummary::class)->expected($this->cashRegister->cashSessions()->findOrFail($sessionId));
        if (! $checkZero && config('cash.blind_close')) {
            return false; // a ciegas: el motivo se pide en el paso 2, cuando ya se ve la diferencia
        }
        $counted = (float) CloseCashSession::total($this->denominations($this->counts));
        if ($checkZero && $counted <= 0 && $expected > 0 && ! $this->confirmZero) {
            $this->addError('counts', sprintf('Contaste $0.00 pero se esperaban $%s. Marca la confirmación si realmente no hay efectivo.', number_format($expected, 2)));

            return true;
        }
        if (abs(round($counted - $expected, 2)) > 0.001 && trim($this->notes) === '') {
            $this->addError('notes', 'Hay una diferencia: explica el motivo antes de cerrar.');
            $this->closeStep = config('cash.blind_close') ? 2 : 1; // el campo de notas está en el paso 1 (en el 2 si es a ciegas)

            return true;
        }

        return false;
    }

    public function close(int $sessionId, CloseCashSession $service): void
    {
        $user = $this->operator('cash.sessions.close');
        $this->validateClose();
        if ($this->closeBlocked($sessionId, true)) {
            return;
        }
        try {
            $service->handle($sessionId, $user, $this->denominations($this->counts), $this->notes);
        } catch (DomainException $exception) {
            $this->addError('counts', $exception->getMessage());

            return;
        }
        $this->notes = '';
        $this->confirmZero = false;
        $this->closeStep = 1;
        $this->closingSessionId = null;
        $this->showClose = false;
        $this->counts = array_fill_keys(array_keys($this->counts), 0);
        $this->preloadOpeningCounts();
        Flux::toast(text: 'Turno cerrado.', variant: 'success');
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
        Flux::toast(text: 'Movimiento pendiente de validación.', variant: 'success');
    }

    public function validateMovement(int $movementId, AuthorizeCashMovement $service): void
    {
        try {
            $service->handle($movementId, $this->operator('cash.movements.authorize'), true);
        } catch (DomainException $exception) {
            Flux::toast(text: $exception->getMessage(), variant: 'warning');

            return;
        }
        Flux::toast(text: 'Movimiento validado.', variant: 'success');
    }

    public function startCancel(int $movementId): void
    {
        $this->operator('cash.movements.authorize');
        $movement = CashMovement::query()->whereKey($movementId)
            ->whereHas('cashSession', fn ($query) => $query->where('cash_register_id', $this->cashRegister->id)->where('status', 'open'))
            ->where('approval_status', 'pending')
            ->first();
        if (! $movement) {
            Flux::toast(text: 'Este movimiento ya no puede validarse ni cancelarse.', variant: 'warning');

            return;
        }
        $this->resetErrorBag();
        $this->cancelReason = '';
        $this->cancelMovementId = $movement->id;
        $this->cancelSummary = ($movement->direction === 'in' ? 'Ingreso' : 'Salida').' de $'.number_format((float) $movement->amount, 2).' · '.$movement->description;
        $this->showCancel = true;
    }

    public function cancelMovement(AuthorizeCashMovement $service): void
    {
        $user = $this->operator('cash.movements.authorize');
        $this->validate(['cancelReason' => 'required|string|max:255'], ['cancelReason.required' => 'Escribe el motivo de la cancelación.', 'cancelReason.max' => 'El motivo no puede pasar de 255 caracteres.']);
        try {
            $service->handle((int) $this->cancelMovementId, $user, false, $this->cancelReason);
        } catch (DomainException $exception) {
            $this->addError('cancelReason', $exception->getMessage());

            return;
        }
        $this->reset(['showCancel', 'cancelMovementId', 'cancelSummary', 'cancelReason']);
        Flux::toast(text: 'Movimiento cancelado.', variant: 'success');
    }

    /** Ingreso | Retiro: cada botón elige su categoría por defecto (depósito / retiro). */
    public function updatedMovementDirection(): void
    {
        $this->category = $this->movementDirection === 'in' ? 'deposit' : 'withdrawal';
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
        $mayOpen = app(CashAccess::class)->mayOpen($this->cashRegister, Auth::user()) && ! $this->cashRegister->cashSessions()->where('status', 'open')->exists();
        $assignableUsers = Auth::user()->can('cash.registers.assign') ? User::query()->where('warehouse_id', Auth::user()->warehouse_id)->orderBy('name')->get(['id', 'name']) : collect();

        $closingExpected = $this->closingSessionId
            ? $summary->expected($this->cashRegister->cashSessions()->findOrFail($this->closingSessionId))
            : 0.0;

        return view('livewire.modules.cash-registers.sessions', compact('sessions', 'summary', 'mayOpen', 'assignableUsers', 'closingExpected'));
    }
}
