<?php

namespace App\Controllers;

use Exception;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class CacheController extends Controller
{
    protected CacheRepository $repository;

    public function __construct(CacheRepository $repository)
    {
        $this->repository = $repository;
    }

    public function destroy(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $flushed = $this->repository
            ->getStore()
            ->flush();

        if (!$flushed)
            throw new Exception('Failed to clear cache.');

        return $response->withStatus(204);
    }
}
