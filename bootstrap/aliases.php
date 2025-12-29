<?php

/**
 * This file contains class aliases for backward compatibility.
 */

foreach ([
    \App\Services\Auth::class => \App\Auth\Auth::class,
    \App\Services\Helpers::class => \App\Helpers::class,
    \App\Services\Modules\LegacyManager::class => [
        \App\Module::class,
        \App\Services\Module::class,
    ],
    \App\Services\Store::class => \App\Store::class,
] as $class => $alias)
    is_array($alias) ?
        array_walk($alias, static fn ($a) => class_alias($class, $a)) :
        class_alias($class, $alias);
