<?php

namespace App\Services\Cash;

use App\Models\CashMovement;
use App\Models\CashSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class RecordManualCashMovement
{
    public const CATEGORIES = ['withdrawal' => 'out', 'expense' => 'out', 'refund' => 'out', 'deposit' => 'in', 'adjustment' => 'in', 'correction' => 'in'];

    public function __construct(private CashAccess $access, private CashAudit $audit) {}

    public function handle(int $sessionId, User $user, string $direction, float $amount, string $reason, string $category, ?string $receiptPath = null): CashMovement
    {
        if (! isset(self::CATEGORIES[$category]) || self::CATEGORIES[$category] !== $direction || $amount <= 0 || trim($reason) === '') {
            throw new DomainException('El movimiento requiere tipo, importe y motivo válidos.');
        }

        return DB::transaction(function () use ($sessionId, $user, $direction, $amount, $reason, $category, $receiptPath): CashMovement {
            $session = CashSession::query()->whereKey($sessionId)
                ->whereHas('cashRegister', fn ($q) => $q->where('warehouse_id', $user->warehouse_id))
                ->lockForUpdate()->firstOrFail();
            if ($session->status !== 'open') {
                throw new DomainException('La sesión está cerrada.');
            }
            if (! $user->can('move', $session)) {
                throw new DomainException('No puedes registrar movimientos en este turno.');
            }

            $movement = $session->cashMovements()->create([
                'direction' => $direction, 'movement_type' => 'manual',
                'category' => $category, 'receipt_path' => $receiptPath,
                'amount' => round($amount, 2), 'description' => trim($reason),
                'approval_status' => 'pending', 'created_by' => $user->id,
                'occurred_at' => now(),
            ]);
            $this->audit->record('cash.movement_requested', $session, $user, ['movement_id' => $movement->id, 'amount' => $amount, 'category' => $category], $reason);

            return $movement;
        }, 3);
    }
}
