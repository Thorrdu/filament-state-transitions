<?php

namespace Thorrdu\FilamentStateTransitions\Drivers;

use Illuminate\Database\Eloquent\Model;

/**
 * Uniform view of a model's state attribute. States are identified by a string "key".
 */
interface StateDriver
{
    /** @return array<string, string> key => label, every state */
    public function options(): array;

    /** Normalise a raw attribute value (enum case, State object, scalar) to a key. */
    public function keyOf(mixed $value): ?string;

    public function label(?string $key): ?string;

    /** @return string|array<int|string, string>|null */
    public function color(?string $key): string | array | null;

    public function icon(?string $key): mixed;

    /** Value stored in the database for this key (for queries). */
    public function databaseValue(string $key): int | string;

    /** @return array<string> keys reachable from the record's current state */
    public function allowedTargets(Model $record, string $attribute): array;

    /** Persist the transition. */
    public function apply(Model $record, string $attribute, string $key): void;
}
