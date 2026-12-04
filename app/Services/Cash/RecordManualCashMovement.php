<?php

namespace App\Services\Cash;

use App\Models\CashMovement;
use App\Models\CashSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class RecordManualCashMovement
{
    public function handle(int $sessionId, User $user, string $direction, float $amount, string $reason): CashMovement
    {
        if (! in_array($direction, ['in', 'out'], true) || $amount <= 0 || trim($reason) === '') {
            throw new DomainException('El movimiento requiere tipo, importe y motivo válidos.');
        }

        return DB::transaction(function () use ($sessionId, $user, $direction, $amount, $reason): CashMovement {
            $session = CashSession::query()->whereKey($sessionId)
                ->whereHas('cashRegister', fn ($q) => $q->where('warehouse_id', $user->warehouse_id))
                ->lockForUpdate()->firstOrFail();
            if ($session->status !== 'open') {
                throw new DomainException('La sesión está cerrada.');
            }

            return $session->cashMovements()->create([
                'direction' => $direction, 'movement_type' => 'manual',
                'amount' => round($amount, 2), 'description' => trim($reason),
                'approval_status' => 'pending', 'created_by' => $user->id,
                'occurred_at' => now(),
            ]);
        }, 3);
    }
}
