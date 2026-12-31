<?php

namespace App\States\Transfer;

class Sent extends TransferState
{
    public static $name = 'sent';

    public function label(): string
    {
        return 'Enviado';
    }
}
