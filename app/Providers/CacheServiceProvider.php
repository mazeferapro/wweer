<?php

namespace App\Providers;

use Illuminate\Cache\CacheManager;
use Illuminate\Cache\MemcachedConnector;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\Repository as CacheRepositoryContract;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Redis\RedisManager;

class CacheServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('files', Filesystem::class);
        $this->app->singleton('redis', static fn (Container $container) => new RedisManager(null, 'predis', $container->config['database.redis']));
        $this->app->bind('memcached.connector', MemcachedConnector::class);

        $this->app->singleton(CacheManager::class, static fn (Application $app) => new CacheManager($app));
        $this->app->alias(CacheManager::class, Factory::class);
        $this->app->singleton(CacheRepositoryContract::class, static fn (Application $app) => $app->make(CacheManager::class)->driver());
        $this->app->alias(CacheRepositoryContract::class, 'cache');
    }
}
