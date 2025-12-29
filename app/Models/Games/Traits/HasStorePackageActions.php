<?php

namespace App\Models\Games\Traits;

use App\Models\StorePackagePurchase;
use App\Models\User;
use App\Traits\InterpolatesExpressions;

trait HasStorePackageActions
{
    use InterpolatesExpressions;

    /**
     * Returns the game-specific store package actions.
     */
    public static function getStorePackageActions(): array
    {
        return [];
    }

    protected static function stringEscapeFactory(string $characters): callable
    {
        return static fn ($attribute) => addcslashes($attribute, $characters);
    }

    protected static function escapedAttributeResolverFactory(string $characters): callable
    {
        return
            static fn (?string $payload, User $user, StorePackagePurchase $purchase) =>
            static::interpolateAttributeExpressions($payload, $purchase, static::stringEscapeFactory($characters));
    }
}
