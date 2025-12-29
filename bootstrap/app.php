<?php

use App\Foundation\Application;
use Kekalainen\SlimIlluminateAutowire\AdvancedCallableResolverProxy;
use Slim\App as SlimApp;
use Slim\CallableResolver;
use Slim\Factory\AppFactory;
use Slim\Interfaces\AdvancedCallableResolverInterface;
use Slim\Interfaces\RouteCollectorProxyInterface;

/**
 * Load constants.
 */
require __DIR__ . '/constants.php';

/**
 * Load configuration.
 */
$config = (require __DIR__ . '/config.php')();

/** @deprecated 2.13.0 */
$settings = &$config;

/**
 * Configure PHP error reporting.
 */
if ($config['development_mode']) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
}

/**
 * Load dependencies.
 */
$loader = require __DIR__ . '/../vendor/autoload.php';

/**
 * Load class aliases.
 */
require __DIR__ . '/aliases.php';

/**
 * Load global helper functions.
 */
require __DIR__ . '/helpers.php';

/**
 * Start a session.
 */
require __DIR__ . '/session.php';

/**
 * Create a global container instance.
 */
$container = new Application();

/**
 * Create a proxied callable resolver for autowiring.
 */
$container->bind(AdvancedCallableResolverInterface::class, CallableResolver::class);
$callableResolver = $container->make(AdvancedCallableResolverProxy::class);

/**
 * Create a global Slim app instance.
 */
AppFactory::setContainer($container);
AppFactory::setCallableResolver($callableResolver);
$slimApp = AppFactory::create();
$container->instance(SlimApp::class, $slimApp);
$container->alias(SlimApp::class, RouteCollectorProxyInterface::class);

/** @deprecated 2.15.0 */
$app = &$slimApp;

/**
 * Set up miscellaneous service container bindings.
 */
(require __DIR__ . '/bindings.php')($container, $slimApp, $config);

/**
 * Register service providers with the service container.
 */
(require __DIR__ . '/providers.php')($container);

/**
 * Boot service providers.
 */
$container->boot();

return $slimApp;
