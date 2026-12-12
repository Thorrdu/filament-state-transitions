<?php

namespace Thorrdu\FilamentStateTransitions\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Thorrdu\FilamentStateTransitions\Concerns\HasStateAttribute;
use Thorrdu\FilamentStateTransitions\Exceptions\TransitionNotAllowed;
use Thorrdu\FilamentStateTransitions\States;
use Thorrdu\FilamentStateTransitions\Transitioner;

/**
 * Opens a modal offering only the transitions allowed from the record's current state
 * (and authorized by its policy). Usage: TransitionAction::make()->attribute('status')
 */
class TransitionAction extends Action
{
    use HasStateAttribute;

    protected bool $withComment = true;

    public static function getDefaultName(): ?string
    {
        return 'transitionState';
    }

    /** Show (default) or hide the optional comment field, passed to the StateTransitioned event. */
    public function comment(bool $condition = true): static
    {
        $this->withComment = $condition;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-state-transitions::messages.transition'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->modalSubmitActionLabel(__('filament-state-transitions::messages.submit'))
            ->visible(fn (?Model $record) => $record && filled(Transitioner::available($record, $this->getStateAttribute())))
            ->schema(function (Model $record) {
                $options = Transitioner::available($record, $this->getStateAttribute());

                return array_filter([
                    Select::make('to')
                        ->label(__('filament-state-transitions::messages.transition_to'))
                        ->options($options)
                        ->default(count($options) === 1 ? array_key_first($options) : null)
                        ->required()
                        ->native(false),
                    $this->withComment
                        ? Textarea::make('comment')->label(__('filament-state-transitions::messages.comment'))->rows(2)
                        : null,
                ]);
            })
            ->action(function (array $data, Model $record, $livewire) {
                $attribute = $this->getStateAttribute();
                try {
                    Transitioner::transition($record, $attribute, (string) $data['to'], array_filter(['comment' => $data['comment'] ?? null]));
                } catch (TransitionNotAllowed) {
                    Notification::make()->danger()->title(__('filament-state-transitions::messages.not_allowed'))->send();

                    return;
                }
                // On an Edit page, sync the form so a later Save does not revert the state.
                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData([$attribute]);
                }
                Notification::make()->success()
                    ->title(__('filament-state-transitions::messages.success', ['state' => States::driver($record, $attribute)->label((string) $data['to'])]))
                    ->send();
            });
    }
}
