<?php

return function () {
    /**
     * Load the configuration file
     */
    $config = require __DIR__ . '/../config.php';

    /** @var array $config */

    /**
     * Load environment variables
     */
    foreach ([
        'STEAM_API_KEY' => &$config['steam_api_key'],
        'DISCORD_API_CLIENT_ID' => &$config['discord_api']['client_id'],
        'DISCORD_API_CLIENT_SECRET' => &$config['discord_api']['client_secret'],
        'DISCORD_API_BOT_TOKEN' => &$config['discord_api']['bot_token'],
        'DISCORD_API_GUILD_ID' => &$config['discord_api']['guild_id'],
        'DB_HOST' => &$config['db']['host'],
        'DB_PORT' => &$config['db']['port'],
        'DB_DATABASE' => &$config['db']['database'],
        'DB_USERNAME' => &$config['db']['username'],
        'DB_PASSWORD' => &$config['db']['password'],
        'CACHE_DRIVER' => &$config['cache']['cache.default'],
        'REDIS_HOST' => &$config['cache']['database.redis']['default']['host'],
        'REDIS_PASSWORD' => &$config['cache']['database.redis']['default']['password'],
        'REDIS_PORT' => &$config['cache']['database.redis']['default']['port'],
        'REDIS_DATABASE' => &$config['cache']['database.redis']['default']['database'],
        'MEMCACHED_HOST' => &$config['cache']['cache.stores.memcached']['servers'][0]['host'],
        'MEMCACHED_PORT' => &$config['cache']['cache.stores.memcached']['servers'][0]['port'],
        'MEMCACHED_WEIGHT' => &$config['cache']['cache.stores.memcached']['servers'][0]['weight'],
        'SESSION_DRIVER' => &$config['session']['driver'],
        'SESSION_LIFETIME' => &$config['session']['lifetime'],
        'DEVELOPMENT_MODE' => &$config['development_mode']
    ] as $key => &$value) {
        if (getenv($key)) $value = getenv($key);
    }

    if ($trustedProxiesCommaDelimited = getenv('TRUSTED_PROXIES'))
        $config['trusted_proxies'] = explode(',', $trustedProxiesCommaDelimited);

    /**
     * Merge values omitted from the configuration file for brevity
     */
    $config = array_merge_recursive([
        'app.timezone' => 'UTC',
        'db' => [
            'driver' => 'mysql',
            'engine' => 'innodb',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_general_ci',
            'timezone'  => '+00:00',
            'prefix' => '',
            'options' => [
                PDO::ATTR_EMULATE_PREPARES => true
            ]
        ],
        'cache' => [
            'cache.stores.array' => [
                'driver' => 'array'
            ],
            'cache.stores.file' => [
                'driver' => 'file',
                'path' => __DIR__ . '/../storage/cache'
            ],
            'cache.stores.redis' => [
                'driver' => 'redis',
                'connection' => 'default'
            ],
            'cache.stores.memcached' => [
                'driver' => 'memcached'
            ],
            'cache.prefix' => strtolower(\CORE_NAME)
        ],
        'laravel-model-caching.enabled' => true,
        'laravel-model-caching.use-database-keying' => true,
        'laravel-model-caching.cache-prefix' => null,
        'laravel-model-caching.store' => null
    ], $config);

    /**
     * Move cache configuration keys to the positions expected by Illuminate\Cache\CacheManager
     */
    $config = array_merge_recursive($config, $config['cache']);
    unset($config['cache']);

    return $config;
};
