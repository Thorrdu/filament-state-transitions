<?php

namespace Thorrdu\FilamentStateTransitions;

use Illuminate\Support\ServiceProvider;

class StateTransitionsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'filament-state-transitions');
        $this->publishes([
            __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/filament-state-transitions'),
        ], 'filament-state-transitions-translations');
    }
}
