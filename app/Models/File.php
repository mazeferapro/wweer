<?php

namespace App\Models;

class File
{
    public const MIME_TYPE_BINARY = 'application/octet-stream';

    protected const MAGICLESS_MIME_TYPES = [
        'bin' => self::MIME_TYPE_BINARY,
        'json' => 'application/json',
        'css'  => 'text/css',
        'js'   => 'text/javascript',
    ];

    protected string $path;

    protected $resource;

    public function __construct(string $path, $resource = null)
    {
        $this->path = $path;
        $this->resource = $resource;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @return static
     */
    public function setPath(string $path)
    {
        $this->path = $path;
        return $this;
    }

    public function getResource()
    {
        return $this->resource;
    }

    /**
     * @return static
     */
    public function setResource($resource)
    {
        $this->resource = $resource;
        return $this;
    }

    public function getBaseName(?string $suffix = null): ?string
    {
        return \basename($this->path, $suffix ?? '');
    }

    public function getExtension(): ?string
    {
        [$name, $extension] = \explode('.', $this->getBaseName()) + [1 => null];
        return $extension;
    }

    /**
     * @return static
     */
    public function setExtension(string $extension)
    {
        $this->setPath(
            substr($path = $this->getPath(), 0, strlen($path) - strlen($current = $this->getExtension()))
                . (empty($current) ? '.' : '') . $extension
        );
        return $this;
    }

    public function getMimeType(): ?string
    {
        if ($mimeType = $this->guessMimeType())
            return $mimeType;

        if (($resource = $this->getResource()) !== null)
            return $this->detectMimeType($resource);

        return null;
    }

    public function guessMimeType(): ?string
    {
        return static::MAGICLESS_MIME_TYPES[$this->getExtension()] ?? null;
    }

    public function detectMimeType($resource): ?string
    {
        return \mime_content_type($resource) ?: null;
    }
}
