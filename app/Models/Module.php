<?php

namespace App\Models;

use Exception;
use Illuminate\Contracts\Foundation\Application;

class Module
{
    protected $baseDirectory;
    protected $description;
    protected $identifier;
    protected $isLoaded;
    protected $name;
    protected $namespacePrefix;
    protected $providers;
    protected $psr4BaseDirectory;
    protected $version;

    public function __construct(
        string $identifier,
        string $version,
        string $baseDirectory = '',
        array $providers = [],
        string $name = '',
        string $description = ''
    ) {
        $this->baseDirectory = $baseDirectory;
        $this->description = $description;
        $this->identifier = $identifier;
        $this->isLoaded = false;
        $this->name = $name;
        $this->providers = $providers;
        $this->version = $version;
    }

    /**
     * Create an instance from an associative array of metadata.
     *
     * @return static
     */
    public static function fromArray(array $metadata)
    {
        $identifier = $metadata['identifier'] ?? null;

        if (empty($identifier))
            throw new Exception('The module identifier must be specified.');

        return new static(
            $identifier,
            $metadata['version'],
            $metadata['baseDir'],
            $metadata['providers'] ?? [],
            $metadata['name'] ?? '',
            $metadata['description'] ?? ''
        );
    }

    /**
     * Register the module with the given application.
     *
     * @return static
     */
    public function register(Application $app)
    {
        if ($this->isLoaded())
            throw new Exception('This module is already registered.');

        $this->registerProviders($app);

        $this->isLoaded = true;

        return $this;
    }

    protected function registerProviders(Application $app): void
    {
        foreach ($this->providers as $provider)
            $app->register($provider);
    }

    /**
     * @return static
     */
    public function setPsr4(string $namespacePrefix, string $baseDirectory)
    {
        if (isset($this->namespacePrefix))
            throw new Exception('The PSR-4 properties may only be set once.');

        $this->namespacePrefix = $namespacePrefix;
        $this->psr4BaseDirectory = $baseDirectory;

        return $this;
    }

    protected function subPath(string $path = '')
    {
        return !empty($path) ? (\DIRECTORY_SEPARATOR . $path) : '';
    }

    public function getBaseDirectory(): string
    {
        return $this->baseDirectory;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getNamespacePrefix(): ?string
    {
        return $this->namespacePrefix;
    }

    /**
     * Get a path relative to this module's base directory.
     */
    public function getPath(string $subPath = ''): string
    {
        return $this->baseDirectory . $this->subPath($subPath);
    }

    public function getPsr4BaseDirectory(): ?string
    {
        return $this->psr4BaseDirectory;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function isLoaded(): bool
    {
        return $this->isLoaded;
    }
}
