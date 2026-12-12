<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures\States;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class InvoiceState extends State
{
    abstract public function color(): string;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Pending::class)
            ->allowTransition(Pending::class, Paid::class)
            ->allowTransition(Pending::class, Cancelled::class, ToCancelled::class)
            ->registerState([Pending::class, Paid::class, Cancelled::class]);
    }
}
