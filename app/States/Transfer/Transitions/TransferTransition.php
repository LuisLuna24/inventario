<?php

namespace App\States\Transfer\Transitions;

use App\Models\Transfer;
use App\Models\User;
use App\States\Transfer\TransferState;
use Spatie\ModelStates\Transition;

/** Cada transición define quién la hace: un permiso y el almacén (origen o destino) del usuario. */
abstract class TransferTransition extends Transition
{
    protected const PERMISSION = '';

    protected const WAREHOUSE = 'origin_warehouse_id';

    /** @var class-string<TransferState> */
    protected const TO = TransferState::class;

    public function __construct(protected Transfer $transfer, protected ?User $user = null) {}

    public function canTransition(): bool
    {
        return $this->user !== null
            && $this->user->warehouse_id !== null
            && (int) $this->transfer->{static::WAREHOUSE} === (int) $this->user->warehouse_id
            && $this->user->can(static::PERMISSION);
    }

    public function handle(): Transfer
    {
        $state = static::TO;
        $this->transfer->status = new $state($this->transfer);
        $this->transfer->save();

        return $this->transfer;
    }
}
