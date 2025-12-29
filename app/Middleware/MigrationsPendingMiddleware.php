<?php

namespace App\Middleware;

use App\Services\Database\Migrator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpForbiddenException;

class MigrationsPendingMiddleware extends Middleware
{
    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        /** @var Migrator */
        $migrator = $this->container->get(Migrator::class);

        if (!$migrator->hasPendingMigrations())
            throw new HttpForbiddenException($request);

        return $handler->handle($request);
    }
}
