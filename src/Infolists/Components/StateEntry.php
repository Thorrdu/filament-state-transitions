<?php

namespace Thorrdu\FilamentStateTransitions\Infolists\Components;

use Filament\Infolists\Components\TextEntry;
use Illuminate\Database\Eloquent\Model;
use Thorrdu\FilamentStateTransitions\States;

/** Infolist badge showing the state's label, color and icon. Usage: StateEntry::make('status') */
class StateEntry extends TextEntry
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
