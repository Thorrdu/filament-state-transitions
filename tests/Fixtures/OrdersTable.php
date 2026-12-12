<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Component;
use Thorrdu\FilamentStateTransitions\Actions\TransitionAction;
use Thorrdu\FilamentStateTransitions\Actions\TransitionBulkAction;
use Thorrdu\FilamentStateTransitions\Tables\Columns\StateColumn;
use Thorrdu\FilamentStateTransitions\Tables\Filters\StateSelectFilter;

class OrdersTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query())
            ->columns([StateColumn::make('status')])
            ->filters([StateSelectFilter::make('status')])
            ->recordActions([TransitionAction::make()])
            ->toolbarActions([TransitionBulkAction::make()]);
    }

    public function render(): string
    {
        return '<div>{{ $this->table }}</div>';
    }
}
