<?php

namespace App\Services\Cash;

use App\Models\CashMovement;
use App\Models\CashSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class AuthorizeCashMovement
{
    public function __construct(private CashAudit $audit) {}

    public function handle(int $movementId, User $user, bool $approve): CashMovement
    {
        return DB::transaction(function () use ($movementId, $user, $approve): CashMovement {
            $movement = CashMovement::query()->whereKey($movementId)
                ->whereHas('cashSession.cashRegister', fn ($q) => $q->where('warehouse_id', $user->warehouse_id))
                ->firstOrFail();
            $session = CashSession::query()->whereKey($movement->cash_session_id)->lockForUpdate()->firstOrFail();
            $movement->refresh();
            if ($session->status !== 'open' || $movement->movement_type !== 'manual' || $movement->approval_status !== 'pending') {
                throw new DomainException('Este movimiento ya no puede autorizarse.');
            }
            if ($movement->created_by === $user->id) {
                throw new DomainException('La solicitud debe autorizarla otra persona.');
            }
            if (! $user->can('cash.movements.authorize') || ! $user->hasAnyRole(['Encargado', 'Administrador']) || ($movement->amount > config('cash.approval_limit', 1000) && ! $user->hasRole('Administrador'))) {
                throw new DomainException('Este importe requiere autorización de administrador.');
            }
            $movement->update([
                'approval_status' => $approve ? 'approved' : 'rejected',
                'authorized_by' => $user->id, 'authorized_at' => now(),
            ]);
            $this->audit->record($approve ? 'cash.movement_approved' : 'cash.movement_rejected', $session, $user, ['movement_id' => $movement->id, 'amount' => $movement->amount]);

            return $movement->refresh();
        }, 3);
    }
}
