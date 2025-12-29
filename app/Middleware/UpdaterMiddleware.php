<?php

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\RouteContext;

class UpdaterMiddleware extends Middleware
{
    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $routeContext = RouteContext::fromRequest($request);
        $route = $routeContext->getRoute();

        if (
            $route->getName() !== 'updater' &&
            !str_starts_with($route->getPattern(), '/api/updater') &&
            !str_starts_with($route->getPattern(), '/api/translations') &&
            !str_starts_with($route->getPattern(), '/css')
        )
            return $this->container->get(ResponseInterface::class)
                ->withHeader('Location', $routeContext->getRouteParser()->urlFor('updater'))
                ->withStatus(302);

        return $handler->handle($request);
    }
}
