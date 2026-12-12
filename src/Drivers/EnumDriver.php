<?php

namespace Thorrdu\FilamentStateTransitions\Drivers;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Thorrdu\FilamentStateTransitions\Contracts\HasTransitions;

class EnumDriver implements StateDriver
{
    /** @param class-string<BackedEnum> $enum */
    public function __construct(protected string $enum) {}

    public function options(): array
    {
        $options = [];
        foreach ($this->enum::cases() as $case) {
            $options[(string) $case->value] = $this->labelOf($case);
        }

        return $options;
    }

    public function keyOf(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return ($value === null || $value === '') ? null : (string) $value;
    }

    public function case(?string $key): ?BackedEnum
    {
        if ($key === null) {
            return null;
        }
        $backing = (new \ReflectionEnum($this->enum))->getBackingType()?->getName();

        if ($backing === 'int') {
            return preg_match('/^-?\d+$/', $key) ? $this->enum::tryFrom((int) $key) : null;
        }

        return $this->enum::tryFrom($key);
    }

    public function label(?string $key): ?string
    {
        $case = $this->case($key);

        return $case ? $this->labelOf($case) : $key;
    }

    public function color(?string $key): string | array | null
    {
        $case = $this->case($key);

        return $case instanceof HasColor ? $case->getColor() : null;
    }

    public function icon(?string $key): mixed
    {
        $case = $this->case($key);

        return $case instanceof HasIcon ? $case->getIcon() : null;
    }

    public function databaseValue(string $key): int | string
    {
        return $this->case($key)?->value ?? $key;
    }

    public function allowedTargets(Model $record, string $attribute): array
    {
        $current = $this->case($this->keyOf($record->getAttribute($attribute)));

        if ($current === null && is_subclass_of($this->enum, HasTransitions::class)) {
            return []; // unknown/empty state: the enum declares its rules, so allow nothing
        }
        if ($current instanceof HasTransitions) {
            $targets = $current->transitions();
        } else {
            $targets = array_filter($this->enum::cases(), fn (BackedEnum $c) => $c !== $current);
        }

        return array_values(array_map(fn (BackedEnum $c) => (string) $c->value, $targets));
    }

    public function apply(Model $record, string $attribute, string $key): void
    {
        $record->setAttribute($attribute, $this->case($key));
        $record->save();
    }

    protected function labelOf(BackedEnum $case): string
    {
        return $case instanceof HasLabel ? (string) $case->getLabel() : Str::headline($case->name);
    }
}
