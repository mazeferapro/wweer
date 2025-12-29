<?php

namespace App\Middleware;

use App\Services\Auth;
use Illuminate\Contracts\Foundation\Application;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class MaintenanceMiddleware extends Middleware
{
    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->container->get(Application::class)->isDownForMaintenance()) {
            $this->container->view->getEnvironment()->addGlobal('maintenance_mode_enabled', true);

            if (!$this->container->get(Auth::class)->isAdmin()) {
                $requestUri = $request->getServerParams()['REQUEST_URI'];

                if (!str_starts_with($requestUri, '/css/dynamic'))
                    return $this->container->view->render($this->container->response->withStatus(503), 'maintenance.twig');
            }
        }

        return $handler->handle($request);
    }
}
