<?php

namespace App\Services\Cash;

use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class OpenCashSession
{
    public function handle(int $registerId, User $user, float $openingAmount): CashSession
    {
        if ($openingAmount < 0 || $user->warehouse_id === null) {
            throw new DomainException('El fondo inicial o el almacén no es válido.');
        }

        return DB::transaction(function () use ($registerId, $user, $openingAmount): CashSession {
            $register = CashRegister::query()->whereKey($registerId)
                ->where('warehouse_id', $user->warehouse_id)->where('is_active', true)
                ->lockForUpdate()->firstOrFail();

            if ($register->cashSessions()->where('status', 'open')->exists()) {
                throw new DomainException('Esta caja ya tiene una sesión abierta.');
            }

            return $register->cashSessions()->create([
                'business_date' => today(), 'opened_by' => $user->id,
                'opened_at' => now(), 'opening_amount' => round($openingAmount, 2),
                'status' => 'open',
            ]);
        }, 3);
    }
}
