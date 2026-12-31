<?php

namespace App\States\Transfer\Transitions;

use App\States\Transfer\Sent;

class Send extends TransferTransition
{
    protected const PERMISSION = 'transfers.send';

    protected const TO = Sent::class;
}
