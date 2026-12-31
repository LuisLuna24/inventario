<?php

namespace App\States\Transfer;

use App\States\Transfer\Transitions\Accept;
use App\States\Transfer\Transitions\Receive;
use App\States\Transfer\Transitions\Reject;
use App\States\Transfer\Transitions\Send;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class TransferState extends State
{
    abstract public function label(): string;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Saved::class)
            ->allowTransition(Requested::class, Saved::class, Accept::class)
            ->allowTransition(Requested::class, Rejected::class, Reject::class)
            ->allowTransition(Saved::class, Sent::class, Send::class)
            ->allowTransition(Sent::class, Received::class, Receive::class);
    }
}
