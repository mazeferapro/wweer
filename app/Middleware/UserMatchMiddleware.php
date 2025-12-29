<?php

namespace App\Middleware;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpForbiddenException;
use Slim\Http\ServerRequest;
use Slim\Routing\RouteContext;

class UserMatchMiddleware extends Middleware
{
    protected ?string $overridePermission;

    public function __construct(ContainerInterface $container, ?string $overridePermission = null)
    {
        parent::__construct($container);
        $this->overridePermission = $overridePermission;
    }

    public function __invoke(ServerRequest $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $route = RouteContext::fromRequest($request)->getRoute();
        $id = $route->getArgument('user_id') ?? $request->getParam('user_id');

        if (
            $id != $this->container->auth->id() &&
            !($this->overridePermission !== null &&
                $this->container->auth->hasPermission($this->overridePermission))
        )
            throw new HttpForbiddenException($request);

        return $handler->handle($request);
    }
}
