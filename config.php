<?php

return [
    /**
     * Steam Web API Key.
     *
     * @link https://steamcommunity.com/dev/apikey
     */
    'steam_api_key' => '',

    /**
     * Discord application.
     *
     * Used for OAuth.
     *
     * @link https://discordapp.com/developers/applications
     */
    'discord_api' => [
        'client_id' => '',
        'client_secret' => '',
        'bot_token' => '',
        'guild_id' => '',
    ],

    /**
     * Database configuration.
     */
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => '',
        'username' => '',
        'password' => '',
    ],

    /**
     * Cache configuration.
     */
    'cache' => [
        /**
         * Cache driver.
         *
         * file:      ./storage/cache
         * array:     per-request cache
         * redis:     @link https://redis.io
         * memcached: @link https://memcached.org
         */
        'cache.default' => 'file',

        /**
         * Redis configuration (if selected above).
         */
        'database.redis' => [
            'cluster' => false,
            'default' => [
                'host' => '127.0.0.1',
                'password' => null,
                'port' => 6379,
                'database' => 0,
            ],
        ],

        /**
         * Memcached configuration (if selected above).
         */
        'cache.stores.memcached' => [
            'servers' => [
                [
                    'host'   => '127.0.0.1',
                    'port'   => 11211,
                    'weight' => 100,
                ],
            ],
        ],
    ],

    'session' => [
        /**
         * Session driver.
         *
         * file:    ./storage/sessions
         * default: PHP session.save_path
         *
         * @link https://www.php.net/manual/en/session.configuration.php#ini.session.save-path
         */
        'driver' => 'file',

        /**
         * Session cookie name.
         *
         * string literal: (the value of the given string)
         * null:           PHP session.name
         *
         * @link https://www.php.net/manual/en/session.configuration.php#ini.session.name
         */
        'name' => strtolower(\CORE_NAME) . '_session',

        /**
         * Session lifetime in seconds.
         *
         * Reset on every request.
         *
         * @link https://www.php.net/manual/en/session.configuration.php#ini.session.gc-maxlifetime
         *
         * seconds * minutes * hours * days * weeks
         */
        'lifetime' => 60 * 60 * 24 * 7 * 4,
    ],

    /**
     * Trusted reverse proxies.
     *
     * Enables determining the client IP address from request headers.
     */
    'trusted_proxies' => [
        // '127.0.0.1',
    ],

    /**
     * Development mode.
     *
     * Enables error output and disables template caching. 
     */
    'development_mode' => false,
];
