<?php

namespace App\Services;

use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;

class Storage
{
    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_PRIVATE = 'private';

    protected const BASE_DIR_NAME = 'blobs';
    protected const DIR_MODE = 0750;

    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function has(string $relativePath, string $visibility = self::VISIBILITY_PRIVATE): bool
    {
        $filePath = $this->getPath(static::prefixVisibility($relativePath, $visibility));

        return \is_file($filePath);
    }

    public function read(string $relativePath, string $visibility = self::VISIBILITY_PRIVATE): ?string
    {
        $filePath = $this->getPath(static::prefixVisibility($relativePath, $visibility));

        if (!\is_file($filePath))
            return null;

        return file_get_contents($filePath);
    }

    /**
     * @return ?resource
     */
    public function readStream(string $relativePath, string $visibility = self::VISIBILITY_PRIVATE)
    {
        $filePath = $this->getPath(static::prefixVisibility($relativePath, $visibility));

        if (!\is_file($filePath))
            return null;

        if (!($resource = @\fopen($filePath, 'r')))
            return null;

        return $resource;
    }

    public function write(string $relativePath, string $payload, string $visibility = self::VISIBILITY_PRIVATE): bool
    {
        $filePath = $this->getPath(static::prefixVisibility($relativePath, $visibility));

        $dirPath = dirname($filePath);

        if (!\is_dir($dirPath)) {
            if (\is_file($dirPath))
                return false;

            \mkdir($dirPath, static::DIR_MODE, true);
        }

        return \is_int(\file_put_contents($filePath, $payload));
    }

    protected static function prefixVisibility(string $subPath, string $visibility): string
    {
        if ($visibility !== self::VISIBILITY_PUBLIC && $visibility !== self::VISIBILITY_PRIVATE)
            throw new InvalidArgumentException('The visibility must be "public" or "private".');

        return $visibility . \DIRECTORY_SEPARATOR . $subPath;
    }

    protected function getPath(string $subPath): string
    {
        return $this->app->storagePath(static::BASE_DIR_NAME . \DIRECTORY_SEPARATOR . $subPath);
    }
}
