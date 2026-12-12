<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Thorrdu\FilamentStateTransitions\Contracts\HasTransitions;

enum OrderStatus: string implements HasColor, HasLabel, HasTransitions
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Paid = 'paid';

    public function transitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::Approved, self::Rejected],
            self::Rejected => [self::Draft],
            self::Approved => [self::Paid],
            self::Paid => [],
        };
    }

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Approved, self::Paid => 'success',
            self::Rejected => 'danger',
            default => 'gray',
        };
    }
}
