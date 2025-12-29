<?php

namespace App\Controllers;

use App\Controllers\ApiResourceController;
use App\Models\Translation;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Slim\Http\Response;

class TranslationController extends ApiResourceController
{
    public function __construct(ContainerInterface $container)
    {
        parent::__construct($container);
        $this->model = Translation::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        header_remove('Pragma');
        $cacheDuration = 604800;

        return $response
            ->withJSON(['data' => $this->container->get('lang')])
            ->withHeader('Cache-Control', "public, max-age=$cacheDuration")
            ->withHeader('Expires', gmdate('D, d M Y H:i:s', time() + $cacheDuration) . ' GMT');
    }

    public function indexJS(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $response = $this->index($request, $response, $args);
        $streamFactory = $this->container->get(StreamFactoryInterface::class);
        $data = 'globalThis.translations=' . json_encode($this->container->get('lang'));

        return $response->withHeader('Content-Type', 'application/javascript')
            ->withBody($streamFactory->createStream($data));
    }

    public function indexLocale(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        return $response->withJSON(['data' => $this->model::where('locale', $args['locale'])->get()->pluck('value', 'key')]);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $value = $request->getParsedBody()['value'] ?? null;
        $this->model::updateOrCreate(['locale' => $args['locale'], 'category' => $args['category'], 'key' => $args['key']], ['value' => $value]);
        $this->cache->forget('lang');
        return $response->withStatus(204);
    }

    public function destroy(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $this->model::where(['locale' => $args['locale'], 'category' => $args['category'], 'key' => $args['key']])->delete();
        $this->cache->forget('lang');
        return $response->withStatus(204);
    }
}
