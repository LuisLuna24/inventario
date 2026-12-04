<?php

namespace App\Services\Cash;

use App\Models\CashSession;

class CashSessionSummary
{
    public function expected(CashSession $session): float
    {
        $balance = $session->cashMovements()
            ->where('approval_status', 'approved')
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN amount WHEN direction = 'out' THEN -amount ELSE 0 END), 0) AS balance")
            ->value('balance');

        return round((float) $session->opening_amount + (float) $balance, 2);
    }
}
