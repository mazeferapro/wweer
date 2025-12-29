<?php

/**
 * This file contains global helpers required by Illuminate components.
 */

use App\Foundation\Application;
use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

if (!function_exists('app')) {
    /**
     * @return Application
     */
    function app($abstract = null, array $parameters = [])
    {
        if (is_null($abstract))
            return Container::getInstance();

        return Container::getInstance()->make($abstract, $parameters);
    }
}

if (!function_exists('base_path')) {
    function base_path($subPath = ''): string
    {
        return app()->basePath($subPath);
    }
}

if (!function_exists('config')) {
    function config($key): string
    {
        /** @var ConfigRepository */
        $config = Container::getInstance()
            ->get(ConfigRepository::class);

        return $config->get($key, '');
    }
}

if (!function_exists('storage_path')) {
    function storage_path($subPath = ''): string
    {
        return app()->storagePath($subPath);
    }
}
