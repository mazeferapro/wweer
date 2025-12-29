<?php

use Http\Factory\Guzzle\StreamFactory;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepositoryContract;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher as DispatcherContract;
use Illuminate\Events\Dispatcher;
use Monolog\ErrorHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Slim\App as SlimApp;

return function (Container $container, SlimApp $slimApp, array $config) {
    /**
     * Set up event dispatcher
     */
    $container->singleton(DispatcherContract::class, function (Container $container) {
        return new Dispatcher($container);
    });

    /**
     * Response builder used by middleware
     */
    $container->singleton(ResponseInterface::class, static fn () => $slimApp->getResponseFactory()->createResponse());
    $container->alias(ResponseInterface::class, 'response');

    $container->bind(StreamFactoryInterface::class, StreamFactory::class);

    /**
     * Make settings available from the container
     *
     * @deprecated 2.13.0
     */
    $container->singleton('settings', static fn () => $config);

    $container->singleton(ConfigRepositoryContract::class, static fn () => new ConfigRepository($config));
    $container->alias(ConfigRepositoryContract::class, 'config');

    /**
     * Set up logging
     */
    $container->singleton(LoggerInterface::class, function () {
        $logger = new Logger(php_sapi_name());

        $logger->pushHandler(new StreamHandler('php://stdout', Logger::INFO));
        $logger->pushHandler(new StreamHandler('php://stderr', Logger::NOTICE, false));
        $logger->pushHandler(new StreamHandler(__DIR__ . '/../storage/logs/app.log', Logger::INFO));

        return $logger;
    });

    $container->alias(LoggerInterface::class, 'logger');

    ErrorHandler::register($container->logger);
};
