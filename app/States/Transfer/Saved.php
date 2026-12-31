<?php

namespace App\States\Transfer;

class Saved extends TransferState
{
    public static $name = 'pending';

    public function label(): string
    {
        return 'Guardado';
    }
}
