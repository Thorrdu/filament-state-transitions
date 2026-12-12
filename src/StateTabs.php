<?php

namespace Thorrdu\FilamentStateTransitions;

use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * List-page tabs, one per state, with record counts.
 *
 *   public function getTabs(): array
 *   {
 *       // Pass the resource query so counts respect tenancy and scopes:
 *       return StateTabs::make(static::getResource()::getEloquentQuery(), 'status');
 *   }
 *
 * A model class name is accepted too (counts then use the model's default query).
 */
class StateTabs
{
    /**
     * @param Builder|class-string<Model> $query
     * @return array<string, Tab>
     */
    public static function make(Builder | string $query, string $attribute = 'status', bool $all = true, bool $counts = true): array
    {
        $query = is_string($query) ? $query::query() : $query;
        $driver = States::driver($query->getModel(), $attribute);
        $column = $query->qualifyColumn($attribute);

        $countsByValue = $counts
            ? $query->clone()->reorder()->toBase()
                ->select("{$column} as state_value")->selectRaw('count(*) as aggregate')
                ->groupBy($column)->pluck('aggregate', 'state_value')->all()
            : [];

        $tabs = [];
        if ($all) {
            $tabs['all'] = Tab::make(__('filament-state-transitions::messages.all'))
                ->badge($counts ? (int) array_sum($countsByValue) : null);
        }
        foreach ($driver->options() as $key => $label) {
            $value = $driver->databaseValue($key);
            $tabs[static::tabKey($key, $tabs)] = Tab::make($label)
                ->icon($driver->icon($key))
                ->badge($counts ? (int) ($countsByValue[$value] ?? 0) : null)
                ->badgeColor($driver->color($key))
                ->query(fn (Builder $query) => $query->where($query->qualifyColumn($attribute), $value));
        }

        return $tabs;
    }

    /** @param array<string, Tab> $existing */
    protected static function tabKey(string $key, array $existing): string
    {
        $tabKey = preg_match('/^[\w-]+$/', $key) ? $key : Str::slug(class_basename(str_replace('\\', '/', $key)), '_');

        return isset($existing[$tabKey]) ? 'state_' . $tabKey . '_' . substr(md5($key), 0, 6) : $tabKey;
    }
}
