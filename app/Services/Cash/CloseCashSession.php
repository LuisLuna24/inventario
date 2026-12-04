<?php

namespace App\Services\Cash;

use App\Models\CashSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CloseCashSession
{
    public const DENOMINATIONS = [0.5, 1, 2, 5, 10, 20, 50, 100, 200, 500, 1000];

    public function __construct(private CashSessionSummary $summary) {}

    /** @param array<int|string, int|string> $counts */
    public function handle(int $sessionId, User $user, array $counts, ?string $notes = null): CashSession
    {
        if ($counts === [] || $user->warehouse_id === null) {
            throw new DomainException('Debes ingresar el conteo por denominaciones.');
        }

        return DB::transaction(function () use ($sessionId, $user, $counts, $notes): CashSession {
            $session = CashSession::query()->whereKey($sessionId)
                ->whereHas('cashRegister', fn ($q) => $q->where('warehouse_id', $user->warehouse_id))
                ->lockForUpdate()->firstOrFail();

            if ($session->status !== 'open') {
                throw new DomainException('La sesión ya está cerrada.');
            }
            if ($session->cashMovements()->where('approval_status', 'pending')->exists()) {
                throw new DomainException('Hay movimientos pendientes de autorización.');
            }

            $counted = 0;
            foreach ($counts as $denomination => $quantity) {
                if (! in_array((float) $denomination, array_map('floatval', self::DENOMINATIONS), true) || ! is_numeric($quantity)
                    || (int) $quantity != $quantity || (int) $quantity < 0) {
                    throw new DomainException('El conteo contiene una denominación o cantidad inválida.');
                }
                $subtotal = round((float) $denomination * (int) $quantity, 2);
                $session->cashCounts()->create([
                    'counted_by' => $user->id, 'counted_at' => now(),
                    'denomination' => $denomination, 'quantity' => (int) $quantity,
                    'subtotal' => $subtotal,
                ]);
                $counted += $subtotal;
            }
            $expected = $this->summary->expected($session);
            $session->update([
                'status' => 'closed', 'closed_by' => $user->id, 'closed_at' => now(),
                'expected_cash' => $expected, 'counted_cash' => round($counted, 2),
                'cash_difference' => round($counted - $expected, 2), 'notes' => $notes,
            ]);

            return $session->refresh();
        }, 3);
    }
}
