<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures\States;

class Pending extends InvoiceState
{
    public static $name = 'pending';

    public function color(): string
    {
        return 'warning';
    }
}
