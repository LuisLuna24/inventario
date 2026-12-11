<?php

namespace App\Services\Cash;

use App\Models\CashRegister;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AssignCashRegister
{
    public function handle(CashRegister $register, User $assignee, User $manager, string $reason): void
    {
        if (! $manager->can('cash.registers.assign') || ! $register->is_active || (int) $register->warehouse_id !== (int) $assignee->warehouse_id || (int) $manager->warehouse_id !== (int) $register->warehouse_id || trim($reason) === '') {
            throw new DomainException('No se puede asignar esta caja.');
        }
        DB::transaction(function () use ($register, $assignee, $manager, $reason) {
            $register = CashRegister::query()->lockForUpdate()->findOrFail($register->id);
            if ($register->cashSessions()->where('status', 'open')->exists()) {
                throw new DomainException('La caja tiene un turno abierto.');
            }
            DB::table('cash_register_user')->where('cash_register_id', $register->id)->where('is_active', true)->update(['is_active' => false, 'assigned_until' => now()]);
            DB::table('cash_register_user')->insert(['cash_register_id' => $register->id, 'user_id' => $assignee->id, 'assigned_from' => now(), 'is_active' => true, 'assigned_by' => $manager->id, 'reason' => trim($reason)]);
            DB::table('audit_logs')->insert(['user_id' => $manager->id, 'warehouse_id' => $manager->warehouse_id, 'cash_register_id' => $register->id, 'auditable_type' => $register->getMorphClass(), 'auditable_id' => $register->id, 'action' => 'cash.assigned', 'after_data' => json_encode(['user_id' => $assignee->id]), 'reason' => $reason, 'ip_address' => request()->ip(), 'user_agent' => substr((string) request()->userAgent(), 0, 500), 'operation_id' => (string) Str::uuid(), 'occurred_at' => now()]);
        }, 3);
    }
}
