<?php

namespace App\Controllers;

use App\Http\Resources\ModuleResource;
use App\Models\Module;
use App\Services\Modules\Manager as ModuleManager;
use GuzzleHttp\Psr7\Stream;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;
use Slim\Http\Response;
use Slim\Http\ServerRequest;

class ModuleController extends Controller
{
    protected ModuleManager $manager;

    public function __construct(ModuleManager $manager)
    {
        $this->manager = $manager;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $modules = $this->manager->getModules(true);

        return $response->withJSON([
            'data' => ModuleResource::collection($modules),
        ]);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $module = $this->manager->getModule($args['identifier']);

        if (!$module instanceof Module)
            throw new HttpNotFoundException($request);

        $body = $request->getParsedBody();

        if (null !== ($enabled = $body['enabled'] ?? null)) {
            $enabled ?
                $this->manager->enable($module) :
                $this->manager->disable($module);
        }

        return $response->withStatus(204);
    }

    public function staticAsset(ServerRequest $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $module = $this->manager->getModule($args['identifier']);

        if (!$module instanceof Module || !$module->isLoaded())
            throw new HttpNotFoundException($request);

        $subPath = str_replace('..', '', $request->getParam('f') ?? '');

        $path = $module->getPath("public/$subPath");

        if (!is_file($path))
            throw new HttpNotFoundException($request);

        $stream = new Stream(fopen($path, 'r'));

        $contentType = 'application/javascript';
        if (strpos($subPath, '.css'))
            $contentType = 'text/css';

        return $this->setCacheMaxAge($response)
            ->withHeader('Content-Type', $contentType)
            ->withBody($stream);
    }
}
