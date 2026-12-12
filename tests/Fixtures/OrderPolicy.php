<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures;

use Illuminate\Foundation\Auth\User;

class OrderPolicy
{
    /** Only "manager" users may approve. */
    public function transitionToApproved(User $user, Order $order): bool
    {
        return $user->getAttribute('name') === 'manager';
    }
}
