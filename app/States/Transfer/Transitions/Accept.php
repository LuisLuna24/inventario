<?php

namespace App\States\Transfer\Transitions;

use App\States\Transfer\Saved;

class Accept extends TransferTransition
{
    protected const PERMISSION = 'transfers.update';

    protected const TO = Saved::class;
}
