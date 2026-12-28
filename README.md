# Filament State Transitions

[![tests](https://github.com/Thorrdu/filament-state-transitions/actions/workflows/tests.yml/badge.svg)](https://github.com/Thorrdu/filament-state-transitions/actions/workflows/tests.yml)
[![Packagist](https://img.shields.io/packagist/v/thorrdu/filament-state-transitions.svg)](https://packagist.org/packages/thorrdu/filament-state-transitions)

**State workflows for Filament v4 and v5.** Turn a status column — a **native PHP enum** or a **spatie/laravel-model-states** state — into colored badges, list tabs with counts, filters, and a **"Change status" action that only offers the transitions allowed** from the current state, guarded by your policies.

![State tabs with counts, colored badges and the Change status action](https://raw.githubusercontent.com/Thorrdu/filament-state-transitions/main/art/cover.jpg)

Only the transitions allowed from the current state are offered — here, an expense awaiting approval can only be approved or rejected:

![Transition modal offering only the allowed next states](https://raw.githubusercontent.com/Thorrdu/filament-state-transitions/main/art/transition-modal.png)

```php
StateColumn::make('status');           // colored badge
StateSelectFilter::make('status');     // filter by state
TransitionAction::make();              // modal: only allowed next states
TransitionBulkAction::make();          // move many records, skip the invalid ones
StateTabs::make($query);               // one list tab per state, with counts
```

## Why

- **Works with plain enums.** No state-machine library required: implement one method on your enum to declare the allowed transitions.
- **Works with spatie/laravel-model-states** too: same components, detected from the model cast. Custom `Transition` classes and their `canTransition()` checks are respected (transitions whose class needs constructor arguments are not offered by the generic actions).
- **Safe by default.** Transitions are re-checked on fresh data inside a database transaction with a row lock (`SELECT ... FOR UPDATE` on MySQL, MariaDB and PostgreSQL), so two users can't both move the same record from a stale page. The event is fired after commit. Forbidden targets are never offered, and are rejected if posted anyway.
- **Authorization with your policies**: add `transitionToApproved()` to your policy and only the right users see "Approved".
- **Event on every transition** (`StateTransitioned`: from, to, user, comment) for history, notifications and webhooks.
- Translated in English, French, Dutch and German.

## Installation

```bash
composer require thorrdu/filament-state-transitions
```

Requires PHP 8.3+, Laravel 12 or 13 and Filament 4 or 5. No migration, no config.

## 1. Define your states

### With a native enum

```php
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Thorrdu\FilamentStateTransitions\Contracts\HasTransitions;

enum OrderStatus: string implements HasLabel, HasColor, HasTransitions
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function transitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::Approved, self::Rejected],
            self::Rejected => [self::Draft],
            self::Approved => [],
        };
    }

    public function getLabel(): string { return ucfirst($this->value); }

    public function getColor(): string
    {
        return match ($this) {
            self::Approved => 'success',
            self::Rejected => 'danger',
            default => 'gray',
        };
    }
}

// Model
protected $casts = ['status' => OrderStatus::class];
```

Labels, colors and icons come from Filament's `HasLabel`, `HasColor` and `HasIcon`. An enum **without** `HasTransitions` allows moving to any other case. String- and int-backed enums are supported.

### With spatie/laravel-model-states

Nothing to change: keep your `State` classes and `StateConfig`. For labels, colors and icons, implement `HasLabel` / `HasColor` / `HasIcon` on your states, or add `label()`, `color()` or `icon()` methods. Otherwise the class name is used as the label.

## 2. Use the components

```php
use Thorrdu\FilamentStateTransitions\Actions\TransitionAction;
use Thorrdu\FilamentStateTransitions\Actions\TransitionBulkAction;
use Thorrdu\FilamentStateTransitions\Tables\Columns\StateColumn;
use Thorrdu\FilamentStateTransitions\Tables\Filters\StateSelectFilter;

public static function table(Table $table): Table
{
    return $table
        ->columns([
            StateColumn::make('status'),
        ])
        ->filters([
            StateSelectFilter::make('status')->multiple(),
        ])
        ->recordActions([
            TransitionAction::make(),                         // attribute "status" by default
        ])
        ->toolbarActions([
            TransitionBulkAction::make(),
        ]);
}
```

Use another attribute with `->attribute('state')`. Hide the comment field with `->comment(false)`.

Infolist:

```php
use Thorrdu\FilamentStateTransitions\Infolists\Components\StateEntry;

StateEntry::make('status');
```

Record page header (view or edit page):

```php
protected function getHeaderActions(): array
{
    return [TransitionAction::make()];
}
```

List tabs, one per state with a count badge:

```php
use Thorrdu\FilamentStateTransitions\StateTabs;

public function getTabs(): array
{
    // Pass the resource query so counts respect tenancy, soft deletes and other scopes.
    return StateTabs::make(static::getResource()::getEloquentQuery(), 'status');
}
```

A model class (`StateTabs::make(Order::class)`) also works, but its counts then ignore the resource's scoping.

## 3. Authorize transitions with policies

The first matching method on the model's policy is used:

```php
class OrderPolicy
{
    // One method per target state: transitionTo + state name in StudlyCase.
    public function transitionToApproved(User $user, Order $order): bool
    {
        return $user->hasRole('manager');
    }

    // Or one generic method for every transition.
    public function transition(User $user, Order $order, string $to, string $attribute): bool
    {
        return true;
    }
}
```

Without a policy, or without these methods, every transition allowed by the state rules is permitted.

## 4. React to transitions

```php
use Thorrdu\FilamentStateTransitions\Events\StateTransitioned;

Event::listen(function (StateTransitioned $event) {
    // $event->record, $event->attribute, $event->from, $event->to,
    // $event->data['comment'] ?? null, $event->user
});
```

You can also transition from code, with the same checks:

```php
use Thorrdu\FilamentStateTransitions\Transitioner;

Transitioner::available($order, 'status');           // ['approved' => 'Approved', ...]
Transitioner::transition($order, 'status', 'approved', ['comment' => 'OK']);
```

`Transitioner::transition()` throws `TransitionNotAllowed` when the rules or the policy refuse it.

## Pro version

A **Pro** version is in preparation: transition history timeline, **approval steps** (N approvers, an "Awaiting my approval" inbox, notifications), multi-step transition forms, and a state diagram. [Tell us which feature you need first](https://github.com/Thorrdu/filament-state-transitions/discussions/1).

## Testing

```bash
composer install
vendor/bin/pest
```

The CI runs the suite on PHP 8.3 and 8.4, Filament 4 and 5, and Laravel 12 and 13.

## License

MIT. See [LICENSE.md](LICENSE.md).
