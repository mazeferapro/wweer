<?php

namespace App\Models;

use App\Events\SettingSaved;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

class Setting extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $dispatchesEvents = [
        'saved' => SettingSaved::class,
    ];

    protected static $protectedSettings = [];

    static function categorized(): Collection
    {
        static $collection;

        if ($collection !== null)
            return $collection;

        $collection = static::getIgnoreQueryException()->mapToGroups(
            static fn ($setting) => [$setting['category'] => $setting]
        )->map(
            static fn ($category) => $category->mapWithKeys(
                static fn (Setting $setting) => [$setting['setting'] => $setting['value']]
            )
        );

        return $collection;
    }

    static function getByCategory(string $category): Collection
    {
        return static::categorized()->get($category) ?? new Collection();
    }

    /**
     * Get protected settings by category.
     */
    public static function getProtected(string $category): array
    {
        return static::$protectedSettings[$category] ?? [];
    }

    /**
     * Restrict modifying a setting to users with the given permission.
     */
    public static function protect(string $category, string $permission, string $name = '*'): void
    {
        if (!array_key_exists($category, static::$protectedSettings))
            static::$protectedSettings[$category] = [];

        static::$protectedSettings[$category][$name] = $permission;
    }

    /**
     * Attempts to call the get method and gracefully
     * returns an empty collection if the query fails.
     */
    protected static function getIgnoreQueryException(): Collection
    {
        try {
            return static::get();
        } catch (QueryException $exception) {
            return new Collection();
        }
    }
}
