<?php

namespace App\States\Transfer;

class Rejected extends TransferState
{
    public static $name = 'rejected';

    public function label(): string
    {
        return 'Rechazado';
    }
}
