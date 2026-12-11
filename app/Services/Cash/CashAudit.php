<?php

namespace App\Services\Cash;

use App\Models\CashSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CashAudit
{
    public function record(string $action, CashSession $session, User $user, array $after = [], ?string $reason = null): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $user->id, 'warehouse_id' => $user->warehouse_id,
            'cash_register_id' => $session->cash_register_id, 'cash_session_id' => $session->id,
            'auditable_type' => $session->getMorphClass(), 'auditable_id' => $session->id,
            'action' => $action, 'after_data' => json_encode($after), 'reason' => $reason,
            'ip_address' => request()->ip(), 'user_agent' => substr((string) request()->userAgent(), 0, 500),
            'operation_id' => (string) Str::uuid(), 'occurred_at' => now(),
        ]);
    }
}
