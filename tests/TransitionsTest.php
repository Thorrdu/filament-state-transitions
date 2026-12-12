<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Event;
use Thorrdu\FilamentStateTransitions\Events\StateTransitioned;
use Thorrdu\FilamentStateTransitions\Exceptions\TransitionNotAllowed;
use Thorrdu\FilamentStateTransitions\States;
use Thorrdu\FilamentStateTransitions\StateTabs;
use Thorrdu\FilamentStateTransitions\Tests\Fixtures\Invoice;
use Thorrdu\FilamentStateTransitions\Tests\Fixtures\Order;
use Thorrdu\FilamentStateTransitions\Tests\Fixtures\OrdersTable;
use Thorrdu\FilamentStateTransitions\Tests\Fixtures\OrderStatus;
use Thorrdu\FilamentStateTransitions\Tests\Fixtures\States\Paid;
use Thorrdu\FilamentStateTransitions\Tests\Fixtures\States\Pending;
use Thorrdu\FilamentStateTransitions\Transitioner;

use Livewire\Livewire;

function user(string $name = 'clerk'): User
{
    $user = new User;
    $user->forceFill(['name' => $name])->save();

    return $user;
}

// ---- Drivers ----

it('reads labels, colors and options from a backed enum', function () {
    $d = States::driver(Order::class, 'status');
    expect($d->options())->toBe(['draft' => 'Draft', 'submitted' => 'Submitted', 'approved' => 'Approved', 'rejected' => 'Rejected', 'paid' => 'Paid'])
        ->and($d->keyOf(OrderStatus::Approved))->toBe('approved')
        ->and($d->color('rejected'))->toBe('danger')
        ->and($d->label('unknown'))->toBe('unknown');
});

it('follows HasTransitions on enums, and allows every other case otherwise (int-backed)', function () {
    $order = Order::create(['status' => OrderStatus::Submitted, 'priority' => 1]);
    expect(States::driver($order, 'status')->allowedTargets($order, 'status'))->toBe(['approved', 'rejected'])
        ->and(States::driver($order, 'priority')->allowedTargets($order, 'priority'))->toBe(['2', '3'])
        ->and(States::driver($order, 'priority')->options())->toBe(['1' => 'Low', '2' => 'High', '3' => 'Urgent']);
});

it('reads spatie states, their morph names, colors and allowed transitions', function () {
    $invoice = Invoice::create(['state' => Pending::class]);
    $d = States::driver($invoice, 'state');
    expect($d->options())->toEqualCanonicalizing(['pending' => 'Pending', 'paid' => 'Paid', 'cancelled' => 'Cancelled'])
        ->and($d->keyOf($invoice->state))->toBe('pending')
        ->and($d->color('paid'))->toBe('success')
        ->and($d->allowedTargets($invoice, 'state'))->toBe(['paid']); // ToCancelled needs a constructor arg
})->skip(! class_exists(Spatie\ModelStates\State::class), 'spatie/laravel-model-states not installed');

it('rejects attributes that are not cast to a state type', function () {
    States::driver(Order::class, 'id');
})->throws(InvalidArgumentException::class);

// ---- Transitioner ----

it('transitions an enum state, fires the event with from/to/comment/user', function () {
    Event::fake([StateTransitioned::class]);
    $this->actingAs($user = user());
    $order = Order::create(['status' => OrderStatus::Draft]);

    Transitioner::transition($order, 'status', 'submitted', ['comment' => 'ready']);

    expect($order->status)->toBe(OrderStatus::Submitted)
        ->and($order->fresh()->status)->toBe(OrderStatus::Submitted);
    Event::assertDispatched(StateTransitioned::class, fn ($e) => $e->from === 'draft' && $e->to === 'submitted'
        && $e->data === ['comment' => 'ready'] && $e->user->is($user) && $e->record->is($order));
});

it('transitions a spatie state', function () {
    $invoice = Invoice::create(['state' => Pending::class]);
    Transitioner::transition($invoice, 'state', 'paid');
    expect($invoice->fresh()->state)->toBeInstanceOf(Paid::class);
})->skip(! class_exists(Spatie\ModelStates\State::class), 'spatie/laravel-model-states not installed');

it('refuses transitions not allowed by the rules', function () {
    $order = Order::create(['status' => OrderStatus::Draft]);
    Transitioner::transition($order, 'status', 'paid');
})->throws(TransitionNotAllowed::class);

it('re-checks rules on fresh data (stale model cannot transition twice)', function () {
    $order = Order::create(['status' => OrderStatus::Draft]);
    $stale = Order::find($order->id);
    Transitioner::transition($order, 'status', 'submitted');
    Transitioner::transition($stale, 'status', 'submitted'); // already submitted in DB
})->throws(TransitionNotAllowed::class);

it('applies the policy transitionTo{State} guard', function () {
    $order = Order::create(['status' => OrderStatus::Submitted]);

    $this->actingAs(user('clerk'));
    expect(Transitioner::available($order, 'status'))->toBe(['rejected' => 'Rejected'])
        ->and(Transitioner::can($order, 'status', 'approved'))->toBeFalse();

    $this->actingAs(user('manager'));
    expect(Transitioner::available($order, 'status'))->toBe(['approved' => 'Approved', 'rejected' => 'Rejected']);
});

// ---- Tabs ----

it('builds one tab per state with counts', function () {
    Order::create(['status' => OrderStatus::Draft]);
    Order::create(['status' => OrderStatus::Draft]);
    Order::create(['status' => OrderStatus::Paid]);

    $tabs = StateTabs::make(Order::class, 'status');

    expect(array_keys($tabs))->toBe(['all', 'draft', 'submitted', 'approved', 'rejected', 'paid'])
        ->and($tabs['all']->getBadge())->toEqual(3)
        ->and($tabs['draft']->getBadge())->toEqual(2)
        ->and($tabs['submitted']->getBadge())->toEqual(0)
        ->and($tabs['paid']->getBadgeColor())->toBe('success');
});

// ---- Livewire / Filament table ----

it('renders the state badge and filters by state', function () {
    $this->actingAs(user());
    $draft = Order::create(['status' => OrderStatus::Draft]);
    $paid = Order::create(['status' => OrderStatus::Paid]);

    Livewire::test(OrdersTable::class)
        ->assertCanSeeTableRecords([$draft, $paid])
        ->assertTableColumnFormattedStateSet('status', 'Draft', $draft)
        ->filterTable('status', 'paid')
        ->assertCanSeeTableRecords([$paid])
        ->assertCanNotSeeTableRecords([$draft]);
});

it('runs the transition action from a table row', function () {
    $this->actingAs(user());
    $order = Order::create(['status' => OrderStatus::Draft]);

    Livewire::test(OrdersTable::class)
        ->callAction(TestAction::make('transitionState')->table($order), ['to' => 'submitted', 'comment' => 'ok'])
        ->assertHasNoFormErrors()
        ->assertNotified('Status changed to Submitted.');

    expect($order->fresh()->status)->toBe(OrderStatus::Submitted);
});

it('hides the row action when no transition is available', function () {
    $this->actingAs(user());
    $paid = Order::create(['status' => OrderStatus::Paid]);

    Livewire::test(OrdersTable::class)->assertActionHidden(TestAction::make('transitionState')->table($paid));
});

it('does not offer a target forbidden by the policy', function () {
    $this->actingAs(user('clerk'));
    $order = Order::create(['status' => OrderStatus::Submitted]);

    Livewire::test(OrdersTable::class)
        ->callAction(TestAction::make('transitionState')->table($order), ['to' => 'approved'])
        ->assertHasFormErrors(['to']);

    expect($order->fresh()->status)->toBe(OrderStatus::Submitted);
});

it('bulk-transitions selected records and skips the ones not allowed', function () {
    $this->actingAs(user());
    $a = Order::create(['status' => OrderStatus::Draft]);
    $b = Order::create(['status' => OrderStatus::Draft]);
    $c = Order::create(['status' => OrderStatus::Paid]);

    Livewire::test(OrdersTable::class)
        ->selectTableRecords([$a, $b, $c])
        ->callAction(TestAction::make('transitionStateBulk')->table()->bulk(), ['to' => 'submitted'])
        ->assertNotified('2 record(s) updated, 1 skipped (transition not allowed).');

    expect($a->fresh()->status)->toBe(OrderStatus::Submitted)
        ->and($b->fresh()->status)->toBe(OrderStatus::Submitted)
        ->and($c->fresh()->status)->toBe(OrderStatus::Paid);
});

// ---- Regression tests from code review ----

it('scopes tab counts to the given query (tenancy, scopes)', function () {
    Order::create(['status' => OrderStatus::Draft, 'priority' => 1]);
    Order::create(['status' => OrderStatus::Draft, 'priority' => 2]);
    Order::create(['status' => OrderStatus::Paid, 'priority' => 2]);

    $tabs = StateTabs::make(Order::query()->where('priority', 2), 'status');

    expect($tabs['all']->getBadge())->toEqual(2)
        ->and($tabs['draft']->getBadge())->toEqual(1)
        ->and($tabs['paid']->getBadge())->toEqual(1);
});

it('offers nothing from an empty state when the enum declares its rules', function () {
    $order = new Order(['priority' => 1]);
    $order->setRawAttributes(['status' => null, 'priority' => 1]);
    expect(States::driver($order, 'status')->allowedTargets($order, 'status'))->toBe([]);
});

it('does not coerce non-numeric keys of int-backed enums', function () {
    expect(States::driver(Order::class, 'priority')->label('abc'))->toBe('abc')
        ->and(States::driver(Order::class, 'priority')->label('2'))->toBe('High');
});

it('refuses to transition a record that no longer exists', function () {
    $order = Order::create(['status' => OrderStatus::Draft]);
    Order::whereKey($order->id)->delete();
    Transitioner::transition($order, 'status', 'submitted');
})->throws(TransitionNotAllowed::class);

it('fires the event after commit: a failing listener does not roll back', function () {
    $order = Order::create(['status' => OrderStatus::Draft]);
    $seen = null;
    Event::listen(StateTransitioned::class, function (StateTransitioned $e) use (&$seen) {
        $seen = Order::find($e->record->id)->status;
        throw new RuntimeException('listener failed');
    });

    expect(fn () => Transitioner::transition($order, 'status', 'submitted'))->toThrow(RuntimeException::class);
    expect($seen)->toBe(OrderStatus::Submitted)
        ->and($order->fresh()->status)->toBe(OrderStatus::Submitted);
});

it('keeps unsaved changes to other attributes on the record', function () {
    $order = Order::create(['status' => OrderStatus::Draft, 'priority' => 1]);
    $order->priority = 3; // not saved
    Transitioner::transition($order, 'status', 'submitted');
    expect($order->priority->value)->toBe(3)
        ->and($order->isDirty('priority'))->toBeTrue()
        ->and($order->isDirty('status'))->toBeFalse();
});

it('cannot run a spatie transition that requires arguments', function () {
    $invoice = Invoice::create(['state' => Pending::class]);
    Transitioner::transition($invoice, 'state', 'cancelled');
})->skip(! class_exists(Spatie\ModelStates\State::class), 'spatie/laravel-model-states not installed')->throws(TransitionNotAllowed::class);
