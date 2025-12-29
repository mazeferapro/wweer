<?php

namespace App\Services;

use Illuminate\Container\Container;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository as CacheRepositoryContract;

class Cache
{
    protected CacheRepositoryContract $repository;

    public function __construct(?CacheRepositoryContract $repository = null) {
        $this->repository = $repository ?? static::getRepository();
    }

    public static function getRepository(): CacheRepositoryContract
    {
        return Container::getInstance()
            ->get(CacheRepositoryContract::class);
    }

    public function getLock(string $name, int $ttlSeconds = 0): ?Lock
    {
        if (($store = $this->repository->getStore()) instanceof LockProvider)
            $lock = $store->lock($name, $ttlSeconds);

        return $lock ?? null;
    }

    public static function acquireLock(Lock $lock, int $timeoutSeconds = 30): bool
    {
        try {
            return $lock->block($timeoutSeconds);
        } catch (LockTimeoutException $exception) {
            return false;
        }
    }
}
