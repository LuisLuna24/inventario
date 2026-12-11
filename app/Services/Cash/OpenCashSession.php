<?php

namespace App\Services\Cash;

use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class OpenCashSession
{
    public function __construct(private CashAccess $access, private CashAudit $audit) {}

    public function handle(int $registerId, User $user, array $counts): CashSession
    {
        $normalized = CloseCashSession::normalizeCounts($counts);
        $openingAmount = CloseCashSession::total($normalized);

        return DB::transaction(function () use ($registerId, $user, $openingAmount, $normalized): CashSession {
            $register = CashRegister::query()->whereKey($registerId)
                ->where('warehouse_id', $user->warehouse_id)->where('is_active', true)
                ->lockForUpdate()->firstOrFail();

            if (! $user->can('cash.sessions.open') || ! $this->access->assigned($register, $user)) {
                throw new DomainException('No tienes esta caja asignada.');
            }

            if ($register->cashSessions()->where('status', 'open')->exists()) {
                throw new DomainException('Esta caja ya tiene una sesión abierta.');
            }

            $session = $register->cashSessions()->create([
                'business_date' => today(), 'opened_by' => $user->id,
                'opened_at' => now(), 'opening_amount' => round($openingAmount, 2),
                'status' => 'open', 'responsible_user_id' => $user->id,
            ]);
            foreach ($normalized as $denomination => $quantity) {
                $session->cashCounts()->create(['count_type' => 'opening', 'counted_by' => $user->id, 'counted_at' => now(), 'denomination' => $denomination, 'quantity' => $quantity, 'subtotal' => round($denomination * $quantity, 2)]);
            }
            $this->audit->record('cash.opened', $session, $user, ['opening_amount' => $openingAmount, 'counts' => $normalized]);

            return $session;
        }, 3);
    }
}
