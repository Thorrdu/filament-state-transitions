# Changelog

## v0.2.0 — 2026-12-28

- Requires PHP 8.3 or later. Current Filament 4 and 5 releases depend on openspout 4.33, which no longer installs on PHP 8.2.
- CI: PHP 8.2 removed from the test matrix, actions/checkout v5.
- Docs: screenshots and cover.

## v0.1.0 — 2026-12-12

- Native backed enums (with optional `HasTransitions`) and spatie/laravel-model-states, detected from the model cast.
- `StateColumn`, `StateEntry`, `StateSelectFilter`, `StateTabs`.
- `TransitionAction` and `TransitionBulkAction`: only allowed transitions, policy guard, row lock, optional comment.
- `StateTransitioned` event.
- Translations: en, fr, nl, de. Filament v4 and v5.
