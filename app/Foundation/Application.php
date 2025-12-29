<?php

namespace App\Foundation;

use Exception;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Illuminate\Contracts\Foundation\Application as ApplicationContract;
use Illuminate\Support\ServiceProvider;
use Psr\Container\ContainerInterface;

class Application extends Container implements ApplicationContract
{
    protected $basePath;

    protected $serviceProviders = [];

    public function __construct()
    {
        $this->basePath = realpath(__DIR__ . '/../..');

        static::setInstance($this);

        $this->instance(static::class, $this);

        foreach ([
            ApplicationContract::class,
            Container::class,
            ContainerContract::class,
            ContainerInterface::class,
        ] as $alias)
            $this->alias(static::class, $alias);
    }

    protected function notImplemented()
    {
        throw new Exception('Interface method not implemented.');
    }

    public function version(): string
    {
        return \CORE_VERSION;
    }

    protected function subPath(string $path = ''): string
    {
        return !empty($path) ? (\DIRECTORY_SEPARATOR . $path) : '';
    }

    public function basePath($path = ''): string
    {
        return $this->basePath . $this->subPath($path);
    }

    public function bootstrapPath($path = ''): string
    {
        return $this->basePath('bootstrap') . $this->subPath($path);
    }

    public function configPath($path = ''): string
    {
        $this->notImplemented();
    }

    public function databasePath($path = ''): string
    {
        return $this->basePath('database') . $this->subPath($path);
    }

    public function modulePath($path = ''): string
    {
        return $this->basePath('modules') . $this->subPath($path);
    }

    public function resourcePath($path = ''): string
    {
        return $this->basePath('resources') . $this->subPath($path);
    }

    public function storagePath($path = ''): string
    {
        return $this->basePath('storage') . $this->subPath($path);
    }

    function environment(...$environments)
    {
        return !$this->get('config')->get('development_mode') ? 'production' : 'development';
    }

    public function runningInConsole(): bool
    {
        return \PHP_SAPI === \ARTISAN_BINARY;
    }

    public function runningUnitTests(): bool
    {
        return false;
    }

    public function isDownForMaintenance(): bool
    {
        return is_file($this->storagePath('maintenance.lock'));
    }

    public function registerConfiguredProviders(): void
    {
        $this->notImplemented();
    }

    public function register($provider, $force = false): ServiceProvider
    {
        if (is_string($provider))
            $provider = $this->resolveProvider($provider);

        $provider->register();

        $this->serviceProviders[] = $provider;

        return $provider;
    }

    public function registerDeferredProvider($provider, $service = null): void
    {
        $this->notImplemented();
    }

    public function resolveProvider($provider): ServiceProvider
    {
        return new $provider($this);
    }

    protected function bootProvider(ServiceProvider $provider): void
    {
        $provider->callBootingCallbacks();

        if (method_exists($provider, 'boot'))
            $this->call([$provider, 'boot']);

        $provider->callBootedCallbacks();
    }

    public function boot(): void
    {
        foreach ($this->serviceProviders as $provider)
            $this->bootProvider($provider);
    }

    public function booting($callback): void
    {
        $this->notImplemented();
    }

    public function booted($callback): void
    {
        $this->notImplemented();
    }

    public function bootstrapWith(array $bootstrappers): void
    {
        $this->notImplemented();
    }

    public function getLocale(): string
    {
        $this->notImplemented();
    }

    function getNamespace(): string
    {
        return 'App\\';
    }

    public function getProvider($provider): ?ServiceProvider
    {
        $providers = $this->getProviders($provider);
        return reset($providers);
    }

    public function getProviders($provider): array
    {
        $class = $provider instanceof ServiceProvider ?
            get_class($provider) : (string) $provider;

        return array_filter(
            $this->serviceProviders,
            static fn (ServiceProvider $provider) => $provider instanceof $class
        );
    }

    public function hasBeenBootstrapped(): bool
    {
        $this->notImplemented();
    }

    public function loadDeferredProviders(): void
    {
        $this->notImplemented();
    }

    public function setLocale($locale): void
    {
        $this->notImplemented();
    }

    public function shouldSkipMiddleware(): bool
    {
        $this->notImplemented();
    }

    public function terminate(): void
    {
        $this->notImplemented();
    }
}
