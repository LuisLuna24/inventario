<?php

namespace App\States\Transfer;

class Requested extends TransferState
{
    public static $name = 'requested';

    public function label(): string
    {
        return 'Solicitado';
    }
}
