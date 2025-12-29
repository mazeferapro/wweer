<?php

namespace App\Controllers;

use App\Services\Database\Migrator;
use App\Services\Updater;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpForbiddenException;
use Slim\Http\Response;

class UpdateController extends Controller
{
    public function spa(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $this->view->getEnvironment()->setCache(false);

        return $this->renderComponents(
            $response,
            'Updater',
            [
                'updater-main' => [],
            ],
            null,
            null,
            'templates/app_minimal.twig'
        );
    }

    public function dependencies(ServerRequestInterface $request, Response $response): ResponseInterface
    {
        $updater = $this->container->get(Updater::class);
        return $response->withJSON($updater->checkDependencies());
    }

    public function migrate(ServerRequestInterface $request, Response $response): ResponseInterface
    {
        $updater = $this->container->get(Updater::class);

        if (!$updater->dependenciesFulfilled())
            throw new HttpForbiddenException($request);

        $migrator = $this->container->get(Migrator::class);
        $migrator->run();

        return $response->withStatus(201);
    }
}
