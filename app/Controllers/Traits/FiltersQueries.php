<?php

namespace App\Controllers\Traits;

use Illuminate\Database\Eloquent\Builder;
use Slim\Http\ServerRequest;

trait FiltersQueries
{
    /**
     * An associative array of attributes by which a query may be filtered.
     */
    protected array $allowedFilters = [];

    private static array $FILTER_OPERATORS = [
        'eq' => '=',
        'ne' => '!=',
        'gt' => '>',
        'gte' => '>=',
        'lt' => '<',
        'lte' => '<=',
        'like' => 'like',
        'in' => 'in',
        'null' => 'null',
    ];

    private static string $SEPARATOR_CHARACTER = ',';

    private static string $WILDCARD_CHARACTER = '*';

    /**
     * Applies filters to the given query.
     *
     * @param ServerRequest|array $filters
     */
    protected function applyFilters(Builder $query, $filters, ?array $allowedFiltersOverride = null, ?callable $callback = null, array $columnPrefixes = []): Builder
    {
        if (is_a($filters, ServerRequest::class))
            $filters = $filters->getParam('filter');

        if (!is_array($filters))
            return $query;

        $allowedFilters = $allowedFiltersOverride ?? $this->allowedFilters;

        foreach ($filters as $key => $value) {
            if (is_array($value)) {
                if (array_key_exists($key, $allowedFilters)) {
                    $columnPrefixes[] = $key;

                    $closure = fn (Builder $query) => $this
                        ->applyFilters($query, $filters[$key], $allowedFilters[$key], $callback, $columnPrefixes);

                    if ($callback)
                        $closure($query);
                    else
                        $query->whereHas($key, fn (Builder $query) => $closure($query));
                }

                continue;
            }

            $operatorFallback = self::getFilterOperatorFallback($value);

            [$column, $operator] = explode(':', $key) + [1 => $operatorFallback];

            if (!in_array($column, $allowedFilters))
                continue;

            if (!array_key_exists($operator, static::$FILTER_OPERATORS))
                continue;

            $operator = static::$FILTER_OPERATORS[$operator];

            $value = static::parseFilterValue($value, $operator);

            if ($callback)
                $callback($query, $column, $operator, $value);
            else {
                $column = static::disambiguateFilterColumn($column, $columnPrefixes);

                if (is_array($value))
                    $query->whereIn($column, $value);
                else if ($operator === 'null')
                    $query->whereNull($column, 'and', $value);
                else
                    $query->where($column, $operator, $value);
            }
        }

        return $query;
    }

    protected static function disambiguateFilterColumn(string $column, array $columnPrefixes): string
    {
        if (!empty($columnPrefixes))
            return implode('.', $columnPrefixes) . '.' . $column;

        return $column;
    }

    /**
     * @return string|string[]
     */
    protected static function parseFilterValue(string $value, string $operator)
    {
        if ($operator === 'like')
            return str_replace(static::$WILDCARD_CHARACTER, '%', addcslashes($value, '%'));

        if ($operator === 'in')
            return explode(static::$SEPARATOR_CHARACTER, $value);

        if ($operator === 'null')
            return in_array($value, [0, false, '0', 'false'], true);

        return $value;
    }

    protected static function getFilterOperatorFallback(string $value): string
    {
        if (str_contains($value, static::$SEPARATOR_CHARACTER))
            return 'in';

        if (str_contains($value, static::$WILDCARD_CHARACTER))
            return 'like';

        return 'eq';
    }
}
