<?php

namespace App\Services\Cash;

use App\Models\CashSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CloseCashSession
{
    public const DENOMINATIONS = [0.5, 1, 2, 5, 10, 20, 50, 100, 200, 500, 1000];

    public function __construct(private CashSessionSummary $summary, private CashAccess $access, private CashAudit $audit) {}

    public static function normalizeCounts(array $counts): array
    {
        if ($counts === []) {
            throw new DomainException('Debes ingresar el conteo por denominaciones.');
        }
        $normalized = [];
        foreach ($counts as $denomination => $quantity) {
            $key = (string) $denomination;
            if (! in_array((float) $key, array_map('floatval', self::DENOMINATIONS), true) || ! is_numeric($quantity) || (int) $quantity != $quantity || (int) $quantity < 0 || isset($normalized[$key])) {
                throw new DomainException('El conteo contiene una denominación o cantidad inválida.');
            }
            $normalized[$key] = (int) $quantity;
        }

        return $normalized;
    }

    public static function total(array $counts): float
    {
        $total = 0;
        foreach ($counts as $denomination => $quantity) {
            $total += (float) $denomination * $quantity;
        }

        return round($total, 2);
    }

    /** @param array<int|string, int|string> $counts */
    public function handle(int $sessionId, User $user, array $counts, ?string $notes = null): CashSession
    {
        $counts = self::normalizeCounts($counts);

        return DB::transaction(function () use ($sessionId, $user, $counts, $notes): CashSession {
            $session = CashSession::query()->whereKey($sessionId)
                ->whereHas('cashRegister', fn ($q) => $q->where('warehouse_id', $user->warehouse_id))
                ->lockForUpdate()->firstOrFail();

            if ($session->status !== 'open') {
                throw new DomainException('La sesión ya está cerrada.');
            }
            if (! $user->can('close', $session)) {
                throw new DomainException('No puedes cerrar este turno.');
            }
            if ($session->cashMovements()->where('approval_status', 'pending')->exists()) {
                throw new DomainException('Hay movimientos pendientes de autorización.');
            }

            $counted = self::total($counts);
            $expected = $this->summary->expected($session);
            if (abs($counted - $expected) > 0.001 && trim((string) $notes) === '') {
                throw new DomainException('Explica la diferencia antes de enviar el cierre a revisión.');
            }
            foreach ($counts as $denomination => $quantity) {
                $subtotal = round((float) $denomination * (int) $quantity, 2);
                $session->cashCounts()->create([
                    'count_type' => 'closing',
                    'counted_by' => $user->id, 'counted_at' => now(),
                    'denomination' => $denomination, 'quantity' => (int) $quantity,
                    'subtotal' => $subtotal,
                ]);
            }
            $difference = round($counted - $expected, 2);
            $session->update([
                'status' => $difference === 0.0 ? 'closed' : 'pending_review', 'closed_by' => $user->id, 'closed_at' => now(),
                'expected_cash' => $expected, 'counted_cash' => round($counted, 2),
                'cash_difference' => $difference, 'notes' => $notes,
            ]);
            $this->audit->record('cash.counted', $session, $user, ['expected' => $expected, 'counted' => $counted, 'difference' => $difference, 'counts' => $counts], $notes);

            return $session->refresh();
        }, 3);
    }
}
