<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures\States;

class Paid extends InvoiceState
{
    public static $name = 'paid';

    public function color(): string
    {
        return 'success';
    }
}
