<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Concerns\HasAttributes;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Macroable as BaseMacroable;

/**
 * This trait proxies the Illuminate Macroable trait for compatibility with Eloquent models.
 *
 * It handles dynamic method calls and accessor & mutator existence checks.
 *
 * @mixin HasAttributes
 */
trait Macroable
{
    use BaseMacroable {
        __call as protected macroableCall;
        __callStatic as protected macroableCallStatic;
    }

    public function __call($method, $parameters)
    {
        if (static::hasMacro($method))
            return $this->macroableCall($method, $parameters);

        return parent::__call($method, $parameters);
    }

    public static function __callStatic($method, $parameters)
    {
        if (static::hasMacro($method))
            return static::macroableCallStatic($method, $parameters);

        return parent::__callStatic($method, $parameters);
    }

    public function hasGetMutator($key)
    {
        if (static::hasMutatorMacro('get', $key))
            return true;

        return parent::hasGetMutator($key);
    }

    public function hasSetMutator($key)
    {
        if (static::hasMutatorMacro('set', $key))
            return true;

        return parent::hasSetMutator($key);
    }

    protected static function hasMutatorMacro(string $prefixVerb, string $key)
    {
        return static::hasMacro($prefixVerb . Str::studly($key) . 'Attribute');
    }
}
