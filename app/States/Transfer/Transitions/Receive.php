<?php

namespace App\States\Transfer\Transitions;

use App\States\Transfer\Received;

class Receive extends TransferTransition
{
    protected const PERMISSION = 'transfers.receive';

    protected const WAREHOUSE = 'destination_warehouse_id';

    protected const TO = Received::class;
}
