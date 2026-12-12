<?php

namespace Thorrdu\FilamentStateTransitions;

use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Thorrdu\FilamentStateTransitions\Drivers\EnumDriver;
use Thorrdu\FilamentStateTransitions\Drivers\SpatieDriver;
use Thorrdu\FilamentStateTransitions\Drivers\StateDriver;

/**
 * Resolves the driver for a model's state attribute from its Eloquent cast.
 */
class States
{
    /** @var array<string, StateDriver> */
    protected static array $drivers = [];

    /** @param Model|class-string<Model> $model */
    public static function driver(Model | string $model, string $attribute): StateDriver
    {
        $class = is_string($model) ? $model : $model::class;

        return static::$drivers["{$class}@{$attribute}"] ??= static::resolve($class, $attribute);
    }

    public static function flush(): void
    {
        static::$drivers = [];
    }

    /** @param class-string<Model> $class */
    protected static function resolve(string $class, string $attribute): StateDriver
    {
        $cast = (new $class)->getCasts()[$attribute] ?? null;
        $cast = is_string($cast) ? explode(':', $cast)[0] : null;

        if ($cast && enum_exists($cast) && is_subclass_of($cast, BackedEnum::class)) {
            return new EnumDriver($cast);
        }
        if ($cast && class_exists(\Spatie\ModelStates\State::class) && is_subclass_of($cast, \Spatie\ModelStates\State::class)) {
            return new SpatieDriver($cast, $class);
        }

        throw new InvalidArgumentException(
            "Attribute [{$attribute}] of [{$class}] must be cast to a backed enum or a spatie/laravel-model-states State class."
        );
    }
}
