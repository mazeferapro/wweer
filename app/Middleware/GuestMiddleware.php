<?php

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\RouteContext;

class GuestMiddleware extends Middleware
{
    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->container->auth->check())
            return $this->container->response->withHeader('Location', RouteContext::fromRequest($request)->getRouteParser()->urlFor('landing'))->withStatus(302);

        return $handler->handle($request);
    }
}
