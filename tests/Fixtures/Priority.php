<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures;

/** Int-backed enum without HasTransitions: every other case is reachable. */
enum Priority: int
{
    case Low = 1;
    case High = 2;
    case Urgent = 3;
}
