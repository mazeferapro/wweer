<?php

namespace App\Middleware;

use Carbon\Carbon;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class LastOnlineMiddleware extends Middleware
{
    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->container->auth->check())
            $this->container->auth->user()->update(['last_online' => Carbon::now()]);

        return $handler->handle($request);
    }
}
