<?php

namespace App\Policies;

use App\Models\CashSession;
use App\Models\User;
use App\Services\Cash\CashAccess;

class CashSessionPolicy
{
    public function close(User $user, CashSession $session): bool
    {
        return $user->can('cash.sessions.close') && app(CashAccess::class)->responsible($session, $user);
    }

    public function sell(User $user, CashSession $session): bool
    {
        return $session->status === 'open' && app(CashAccess::class)->responsible($session, $user);
    }

    public function move(User $user, CashSession $session): bool
    {
        return $user->can('cash.movements.create') && $session->status === 'open' && app(CashAccess::class)->responsible($session, $user);
    }
}
