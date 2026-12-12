<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures\States;

class Cancelled extends InvoiceState
{
    public static $name = 'cancelled';

    public function color(): string
    {
        return 'danger';
    }
}
