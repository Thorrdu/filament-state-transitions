<?php

namespace Thorrdu\FilamentStateTransitions\Tables\Columns;

use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Thorrdu\FilamentStateTransitions\States;

/** Badge showing the state's label, color and icon. Usage: StateColumn::make('status') */
class StateColumn extends TextColumn
{
    protected function setUp(): void
    {
        parent::setUp();

        $driver = fn (Model $record) => States::driver($record, $this->getName());

        $this->badge()
            ->formatStateUsing(fn ($state, Model $record) => $driver($record)->label($driver($record)->keyOf($state)))
            ->color(fn ($state, Model $record) => $driver($record)->color($driver($record)->keyOf($state)))
            ->icon(fn ($state, Model $record) => $driver($record)->icon($driver($record)->keyOf($state)));
    }
}
