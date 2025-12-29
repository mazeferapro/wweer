<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait QueryConstructible
{
    /**
     * Constructs a model instance from the given query result and attributes.
     */
    public static function fromQueryBuilderResult(object $queryResult, array $overrideAttributes = []): Model
    {
        /** @var Model */
        $instance = new static;

        $keyName = $instance->getKeyName();

        $attributes = array_merge(
            $instance->fillableFromArray((array) $queryResult),
            [$keyName => $queryResult->{$keyName}],
            $overrideAttributes,
        );

        return $instance->newFromBuilder($attributes);
    }
}
