<?php

use App\Providers\AppServiceProvider;
use App\Providers\CacheServiceProvider;
use App\Providers\ConsoleServiceProvider;
use App\Providers\DatabaseServiceProvider;
use App\Providers\MiddlewareServiceProvider;
use App\Providers\ModuleBootstrapServiceProvider;
use App\Providers\TranslationServiceProvider;
use App\Providers\ViewServiceProvider;
use Illuminate\Contracts\Foundation\Application;

return function (Application $app) {
    foreach ([
        AppServiceProvider::class,
        CacheServiceProvider::class,
        DatabaseServiceProvider::class,
    ] as $provider)
        $app->register($provider);

    if ($app->runningInConsole())
        $app->register(ConsoleServiceProvider::class);
    else
        foreach ([
            MiddlewareServiceProvider::class,
            TranslationServiceProvider::class,
            ViewServiceProvider::class,
        ] as $provider)
            $app->register($provider);

    $app->register(ModuleBootstrapServiceProvider::class);
};
