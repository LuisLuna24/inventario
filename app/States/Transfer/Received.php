<?php

namespace App\States\Transfer;

class Received extends TransferState
{
    public static $name = 'received';

    public function label(): string
    {
        return 'Recibido';
    }
}
