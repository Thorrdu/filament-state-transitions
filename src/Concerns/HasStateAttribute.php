<?php

namespace Thorrdu\FilamentStateTransitions\Concerns;

trait HasStateAttribute
{
    protected string $stateAttribute = 'status';

    /** Name of the model attribute holding the state (default: "status"). */
    public function attribute(string $attribute): static
    {
        $this->stateAttribute = $attribute;

        return $this;
    }

    public function getStateAttribute(): string
    {
        return $this->stateAttribute;
    }
}
