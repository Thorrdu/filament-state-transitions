# Changelog

## v0.1.0 — 2026-12-12

- Native backed enums (with optional `HasTransitions`) and spatie/laravel-model-states, detected from the model cast.
- `StateColumn`, `StateEntry`, `StateSelectFilter`, `StateTabs`.
- `TransitionAction` and `TransitionBulkAction`: only allowed transitions, policy guard, row lock, optional comment.
- `StateTransitioned` event.
- Translations: en, fr, nl, de. Filament v4 and v5.
