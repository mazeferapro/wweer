<?php

namespace App\Middleware;

use App\Services\Request;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpUnauthorizedException;
use Slim\Routing\RouteContext;

class AuthMiddleware extends Middleware
{
    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->container->auth->check()) {
            if (
                $request->getMethod() === 'GET' &&
                !Request::acceptsJson($request)
            ) {
                $routeParser = RouteContext::fromRequest($request)->getRouteParser();

                return $this->container->response->withHeader(
                    'Location',
                    $routeParser->urlFor('auth', [], ['redirect' => $request->getUri()->getPath()])
                )->withStatus(302);
            } else {
                throw new HttpUnauthorizedException($request);
            }
        }

        return $handler->handle($request);
    }
}
