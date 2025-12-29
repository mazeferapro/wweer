<?php

namespace Modules\LoadingScreens\Controllers;

use App\Controllers\Controller;
use App\Models\Module;
use App\Services\Modules\Manager as ModuleManager;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Stream;
use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpNotFoundException;
use Slim\Http\ServerRequest;

class AssetController extends Controller
{
    protected const MAP_ICON_FALLBACK_URL_BASE = 'https://raw.githubusercontent.com/kekalainen/gmod-map-icons/master/maps/thumb/';

    protected Module $module;

    public function __construct(ModuleManager $moduleManager)
    {
        $this->module = $moduleManager->getModule('loading-screens');
    }

    public function mapIcon(ServerRequest $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $format = 'png';
        $subPath = str_replace('..', '', $args['name'] ?? '') . '.' . $format;

        $localPath = $this->module->getPath("public/maps/$subPath");

        if (is_file($localPath)) {
            $stream = new Stream(fopen($localPath, 'r'));
        } else {
            $client = new Client(['http_errors' => false]);
            $res = $client->get(static::MAP_ICON_FALLBACK_URL_BASE . $subPath);

            if ($res->getStatusCode() !== 200)
                throw new HttpNotFoundException($request);

            $stream = $res->getBody();
        }

        return $this->setCacheMaxAge($response)
            ->withHeader('Content-Type', "image/$format")
            ->withBody($stream);
    }
}
