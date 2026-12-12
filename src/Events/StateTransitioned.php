<?php

namespace Thorrdu\FilamentStateTransitions\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired after every transition made through this package (history, notifications, webhooks...). */
class StateTransitioned
{
    use Dispatchable;

    /** @param array<string, mixed> $data extra form data, e.g. ['comment' => '...'] */
    public function __construct(
        public Model $record,
        public string $attribute,
        public ?string $from,
        public string $to,
        public array $data = [],
        public ?Authenticatable $user = null,
    ) {}
}
