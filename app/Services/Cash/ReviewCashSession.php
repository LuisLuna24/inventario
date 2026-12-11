<?php

namespace App\Services\Cash;

use App\Models\CashSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class ReviewCashSession
{
    public function __construct(private CashAudit $audit) {}

    public function handle(int $id, User $reviewer, bool $approve, string $reason): CashSession
    {
        if (! $reviewer->can('cash.differences.approve') || ! $reviewer->hasAnyRole(['Encargado', 'Administrador']) || trim($reason) === '') {
            throw new DomainException('Se requiere autorización y motivo.');
        }

        return DB::transaction(function () use ($id, $reviewer, $approve, $reason) {
            $session = CashSession::query()->whereKey($id)->whereHas('cashRegister', fn ($q) => $q->where('warehouse_id', $reviewer->warehouse_id))->lockForUpdate()->firstOrFail();
            if ($session->status !== 'pending_review' || (int) $session->closed_by === (int) $reviewer->id) {
                throw new DomainException('No puedes revisar este cierre.');
            }
            $session->update(['status' => $approve ? 'closed' : 'review_rejected', 'review_status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'review_reason' => trim($reason)]);
            $this->audit->record($approve ? 'cash.review_approved' : 'cash.review_rejected', $session, $reviewer, ['difference' => $session->cash_difference], $reason);

            return $session->refresh();
        }, 3);
    }
}
