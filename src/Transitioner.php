<?php

namespace Thorrdu\FilamentStateTransitions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Thorrdu\FilamentStateTransitions\Events\StateTransitioned;
use Thorrdu\FilamentStateTransitions\Exceptions\TransitionNotAllowed;

class Transitioner
{
    /**
     * Transitions the current user may perform on the record.
     *
     * @return array<string, string> key => label
     */
    public static function available(Model $record, string $attribute): array
    {
        $driver = States::driver($record, $attribute);
        $out = [];
        foreach ($driver->allowedTargets($record, $attribute) as $key) {
            if (static::authorized($record, $attribute, $key)) {
                $out[$key] = $driver->label($key);
            }
        }

        return $out;
    }

    public static function can(Model $record, string $attribute, string $to): bool
    {
        return in_array($to, States::driver($record, $attribute)->allowedTargets($record, $attribute), true)
            && static::authorized($record, $attribute, $to);
    }

    /**
     * Policy guard. Checked in order, the first method found on the model's policy wins:
     *  - transitionTo{State}(User $user, Model $record)  e.g. transitionToApproved
     *  - transition(User $user, Model $record, string $to, string $attribute)
     * Without a policy (or without these methods) the transition is allowed.
     */
    public static function authorized(Model $record, string $attribute, string $to): bool
    {
        $policy = Gate::getPolicyFor($record);
        if (! $policy) {
            return true;
        }
        $method = 'transitionTo' . Str::studly(class_basename(str_replace('\\', '/', $to)));
        if (method_exists($policy, $method)) {
            return Gate::allows($method, $record);
        }
        if (method_exists($policy, 'transition')) {
            return Gate::allows('transition', [$record, $to, $attribute]);
        }

        return true;
    }

    /**
     * Perform a transition atomically: the row is locked, rules are re-checked on fresh
     * data (so two users cannot both move the same record), then the event is fired.
     *
     * @param array<string, mixed> $data
     * @throws TransitionNotAllowed
     */
    public static function transition(Model $record, string $attribute, string $to, array $data = []): Model
    {
        $driver = States::driver($record, $attribute);

        [$fresh, $from] = DB::transaction(function () use ($record, $attribute, $to, $driver) {
            // Global scopes apply on purpose: a record the user can no longer see
            // (soft-deleted, other tenant...) cannot be transitioned.
            /** @var Model|null $fresh */
            $fresh = $record->newQuery()->lockForUpdate()->find($record->getKey());
            if (! $fresh) {
                throw new TransitionNotAllowed('The record no longer exists or is not accessible.');
            }
            $from = $driver->keyOf($fresh->getAttribute($attribute));

            if (! static::can($fresh, $attribute, $to)) {
                throw new TransitionNotAllowed(sprintf(
                    'Transition of [%s] from [%s] to [%s] is not allowed.', $attribute, $from ?? 'null', $to,
                ));
            }
            try {
                $driver->apply($fresh, $attribute, $to);
            } catch (\Spatie\ModelStates\Exceptions\CouldNotPerformTransition | \ArgumentCountError $e) {
                throw new TransitionNotAllowed($e->getMessage(), previous: $e);
            }

            return [$fresh, $from];
        });

        // Keep unsaved in-memory changes to other attributes; sync only the state and timestamp.
        foreach (array_filter([$attribute, $record->getUpdatedAtColumn()]) as $key) {
            if (array_key_exists($key, $fresh->getAttributes())) {
                $record->setRawAttributes(array_merge($record->getAttributes(), [$key => $fresh->getAttributes()[$key]]));
                $record->syncOriginalAttribute($key);
            }
        }

        // Fired after commit: queued listeners see the new state, and a failing
        // listener cannot roll the transition back.
        event(new StateTransitioned($record, $attribute, $from, $to, $data, auth()->user()));

        return $record;
    }
}
