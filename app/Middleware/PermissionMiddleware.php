<?php

namespace App\Middleware;

use App\Services\Auth;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpForbiddenException;

class PermissionMiddleware extends Middleware
{
    protected string $permission;

    public function __construct(ContainerInterface $container, string $permission)
    {
        parent::__construct($container);
        $this->permission = $permission;
    }

    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        /** @var Auth */
        $auth = $this->container->get(Auth::class);

        if (!$auth->hasPermission($this->permission))
            throw new HttpForbiddenException($request);

        return $handler->handle($request);
    }
}
