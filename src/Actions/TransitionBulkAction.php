<?php

namespace Thorrdu\FilamentStateTransitions\Actions;

use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Thorrdu\FilamentStateTransitions\Concerns\HasStateAttribute;
use Thorrdu\FilamentStateTransitions\Exceptions\TransitionNotAllowed;
use Thorrdu\FilamentStateTransitions\States;
use Thorrdu\FilamentStateTransitions\Transitioner;

/**
 * Move the selected records to one state. Records for which the transition is not
 * allowed (rules or policy) are skipped and counted. Usage: TransitionBulkAction::make()
 */
class TransitionBulkAction extends BulkAction
{
    use HasStateAttribute;

    public static function getDefaultName(): ?string
    {
        return 'transitionStateBulk';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-state-transitions::messages.transition'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->modalSubmitActionLabel(__('filament-state-transitions::messages.submit'))
            ->deselectRecordsAfterCompletion()
            ->schema(fn (string $model) => [
                Select::make('to')
                    ->label(__('filament-state-transitions::messages.transition_to'))
                    ->options(States::driver($model, $this->getStateAttribute())->options())
                    ->required()
                    ->native(false),
                Textarea::make('comment')->label(__('filament-state-transitions::messages.comment'))->rows(2),
            ])
            ->action(function (array $data, Collection $records) {
                $done = $skipped = 0;
                foreach ($records as $record) {
                    try {
                        Transitioner::transition($record, $this->getStateAttribute(), (string) $data['to'], array_filter(['comment' => $data['comment'] ?? null]));
                        $done++;
                    } catch (TransitionNotAllowed) {
                        $skipped++;
                    }
                }
                Notification::make()
                    ->{$skipped ? 'warning' : 'success'}()
                    ->title(__('filament-state-transitions::messages.bulk_result', ['done' => $done, 'skipped' => $skipped]))
                    ->send();
            });
    }
}
