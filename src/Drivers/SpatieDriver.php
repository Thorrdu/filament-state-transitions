<?php

namespace Thorrdu\FilamentStateTransitions\Drivers;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\ModelStates\State;

/**
 * Driver for spatie/laravel-model-states. Labels, colors and icons come from Filament's
 * HasLabel/HasColor/HasIcon contracts or from label()/color()/icon() methods on the state.
 */
class SpatieDriver implements StateDriver
{
    /** @var array<string, State> */
    protected array $instances = [];

    /**
     * @param class-string<State> $baseState
     * @param class-string<Model> $model
     */
    public function __construct(protected string $baseState, protected string $model) {}

    /** @return array<string, class-string<State>> key (morph name) => class */
    public function states(): array
    {
        $states = [];
        foreach ($this->baseState::all() as $class) {
            $states[$class::getMorphClass()] = $class;
        }

        return $states;
    }

    public function options(): array
    {
        return array_map(fn (string $class) => $this->labelOf($this->instance($class)), $this->states());
    }

    public function keyOf(mixed $value): ?string
    {
        if ($value instanceof State) {
            return $value->getValue();
        }
        if (is_string($value) && is_subclass_of($value, State::class)) {
            return $value::getMorphClass();
        }

        return ($value === null || $value === '') ? null : (string) $value;
    }

    public function label(?string $key): ?string
    {
        $class = $this->states()[$key] ?? null;

        return $class ? $this->labelOf($this->instance($class)) : $key;
    }

    public function color(?string $key): string | array | null
    {
        $state = $this->instanceFor($key);
        if ($state instanceof HasColor) {
            return $state->getColor();
        }

        return ($state && method_exists($state, 'color')) ? $state->color() : null;
    }

    public function icon(?string $key): mixed
    {
        $state = $this->instanceFor($key);
        if ($state instanceof HasIcon) {
            return $state->getIcon();
        }

        return ($state && method_exists($state, 'icon')) ? $state->icon() : null;
    }

    public function databaseValue(string $key): int | string
    {
        return $key;
    }

    public function allowedTargets(Model $record, string $attribute): array
    {
        $state = $record->getAttribute($attribute);

        if (! $state instanceof State) {
            return [];
        }
        $targets = [];
        foreach ($state::config()->transitionableStates($state::getMorphClass()) as $target) {
            try {
                if ($state->canTransitionTo($target)) {
                    $targets[] = $target;
                }
            } catch (\ArgumentCountError) {
                // Custom Transition class requiring constructor arguments: it cannot be
                // run from a generic action, so it is not offered.
            }
        }

        return $targets;
    }

    public function apply(Model $record, string $attribute, string $key): void
    {
        $record->getAttribute($attribute)->transitionTo($this->states()[$key] ?? $key);
    }

    protected function instanceFor(?string $key): ?State
    {
        $class = $this->states()[$key] ?? null;

        return $class ? $this->instance($class) : null;
    }

    protected function instance(string $class): State
    {
        return $this->instances[$class] ??= new $class(new ($this->model));
    }

    protected function labelOf(State $state): string
    {
        if ($state instanceof HasLabel) {
            return (string) $state->getLabel();
        }
        if (method_exists($state, 'label')) {
            return (string) $state->label();
        }

        return Str::headline(class_basename($state));
    }
}
