<?php

namespace App\Services\Cash;

use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\User;
use DomainException;

class CashAccess
{
    public function assigned(CashRegister $register, User $user): bool
    {
        return $user->warehouse_id !== null && (int) $register->warehouse_id === (int) $user->warehouse_id
            && $register->assignedUsers()->whereKey($user->id)->wherePivot('is_active', true)
                ->wherePivot('assigned_from', '<=', now())
                ->where(fn ($q) => $q->whereNull('assigned_until')->orWhere('assigned_until', '>', now()))->exists();
    }

    /** Abrir turno exige caja asignada, salvo con `cash.sessions.override`; nunca en otro almacén. */
    public function mayOpen(CashRegister $register, User $user): bool
    {
        return $user->can('cash.sessions.open') && (int) $register->warehouse_id === (int) $user->warehouse_id
            && ($user->can('cash.sessions.override') || $this->assigned($register, $user));
    }

    public function responsible(CashSession $session, User $user): bool
    {
        return (int) $session->responsible_user_id === (int) $user->id
            && (int) $session->cashRegister->warehouse_id === (int) $user->warehouse_id;
    }

    public function requireResponsible(CashSession $session, User $user): void
    {
        if (! $this->responsible($session, $user)) {
            throw new DomainException('Este turno pertenece a otra persona.');
        }
    }
}
