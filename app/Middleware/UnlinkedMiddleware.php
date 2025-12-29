<?php

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\RouteContext;

/**
 * Prevents attempts to link an account from a provider which is already linked.
 */
class UnlinkedMiddleware extends Middleware
{
    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $routeContext = RouteContext::fromRequest($request);
        $args = RouteContext::fromRequest($request)->getRoutingResults()->getRouteArguments();

        $idAttribute = $this->container->auth->getProviders()[$args['provider']]['id_column'] ?? null;

        if (
            isset($idAttribute) &&
            $this->container->auth->check() &&
            $this->container->auth->user()[$idAttribute] !== null
        ) {
            $routeParser = $routeContext->getRouteParser();
            $redirectLocation = $routeParser->urlFor('user', ['id' => $this->container->auth->id()]);

            return $this->container->response
                ->withHeader('Location', $redirectLocation)
                ->withStatus(302);
        }

        return $handler->handle($request);
    }
}
