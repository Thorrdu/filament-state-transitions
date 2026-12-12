<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures\States;

use Spatie\ModelStates\Transition;
use Thorrdu\FilamentStateTransitions\Tests\Fixtures\Invoice;

/** Requires a reason: cannot be run from a generic action. */
class ToCancelled extends Transition
{
    public function __construct(private Invoice $invoice, private string $reason) {}

    public function handle(): Invoice
    {
        $this->invoice->state = new Cancelled($this->invoice);
        $this->invoice->save();

        return $this->invoice;
    }
}
