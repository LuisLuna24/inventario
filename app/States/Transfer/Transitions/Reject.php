<?php

namespace App\States\Transfer\Transitions;

use App\Models\Transfer;
use App\Models\User;
use App\States\Transfer\Rejected;
use DomainException;

class Reject extends TransferTransition
{
    protected const PERMISSION = 'transfers.update';

    protected const TO = Rejected::class;

    public function __construct(Transfer $transfer, ?User $user = null, private string $reason = '')
    {
        parent::__construct($transfer, $user);
    }

    public function handle(): Transfer
    {
        if (trim($this->reason) === '') {
            throw new DomainException('Captura el motivo del rechazo.');
        }

        $this->transfer->rejection_reason = trim($this->reason);

        return parent::handle();
    }
}
