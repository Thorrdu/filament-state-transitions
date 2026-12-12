<?php

namespace Thorrdu\FilamentStateTransitions\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = ['status' => OrderStatus::class, 'priority' => Priority::class];
}
