<?php

namespace Thorrdu\FilamentStateTransitions\Contracts;

/**
 * Implement on a backed enum to declare which states can follow the current one.
 *
 * Enums that do not implement it allow transitions to every other case.
 */
interface HasTransitions
{
    /** @return array<\BackedEnum> */
    public function transitions(): array;
}
