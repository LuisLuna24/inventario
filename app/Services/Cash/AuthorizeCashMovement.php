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

    public function handle(int $movementId, User $user, bool $approve, ?string $reason = null): CashMovement
    {
        $reason = $approve ? null : trim((string) $reason);
        if (! $approve && ($reason === '' || mb_strlen($reason) > 255)) {
            throw new DomainException('Escribe el motivo de la cancelación (máximo 255 caracteres).');
        }

        return DB::transaction(function () use ($movementId, $user, $approve, $reason): CashMovement {
            $movement = CashMovement::query()->whereKey($movementId)
                ->whereHas('cashSession.cashRegister', fn ($q) => $q->where('warehouse_id', $user->warehouse_id))
                ->firstOrFail();
            $session = CashSession::query()->whereKey($movement->cash_session_id)->lockForUpdate()->firstOrFail();
            $movement->refresh();
            if ($session->status !== 'open' || $movement->movement_type !== 'manual' || $movement->approval_status !== 'pending') {
                throw new DomainException('Este movimiento ya no puede validarse ni cancelarse.');
            }
            if ($movement->created_by === $user->id && ! $user->hasRole('Administrador')) {
                throw new DomainException('Otra persona debe validar o cancelar el movimiento que registraste.');
            }
            if (! $user->can('cash.movements.authorize') || ($movement->amount > config('cash.approval_limit', 1000) && ! $user->hasRole('Administrador'))) {
                throw new DomainException('Solo un Administrador puede validar o cancelar este importe.');
            }
            $movement->update([
                'approval_status' => $approve ? 'approved' : 'rejected',
                'authorized_by' => $user->id, 'authorized_at' => now(),
                'cancellation_reason' => $reason,
            ]);
            $this->audit->record($approve ? 'cash.movement_approved' : 'cash.movement_rejected', $session, $user, ['movement_id' => $movement->id, 'amount' => $movement->amount], $reason);

            return $movement->refresh();
        }, 3);
    }
}
