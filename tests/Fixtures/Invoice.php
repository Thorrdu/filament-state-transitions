<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Spatie\ModelStates\HasStates;
use Thorrdu\FilamentStateTransitions\Tests\Fixtures\States\InvoiceState;

class Invoice extends Model
{
    use HasStates;

    protected $guarded = [];

    protected $casts = ['state' => InvoiceState::class];
}
