<?php

namespace Thorrdu\FilamentStateTransitions\Tables\Filters;

use Filament\Tables\Filters\SelectFilter;
use Thorrdu\FilamentStateTransitions\States;

/** Select filter listing every state. Usage: StateSelectFilter::make('status')->multiple() */
class StateSelectFilter extends SelectFilter
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->options(fn (SelectFilter $filter) => States::driver($filter->getTable()->getModel(), $filter->getAttribute())->options());
    }
}
