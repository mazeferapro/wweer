<?php

namespace App\Controllers;

use App\Models\StorePackage;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;

class StorePackageController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = StorePackage::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $serverId = $request->getQueryParams()['server_id'] ?? null;

        $data = StorePackage::when(!empty($serverId), function ($query) use ($serverId) {
            $query->where('server_id', $serverId);
        })->orderBy('order');

        return $response->withJSON(['data' => $data->get()]);
    }

    public function destroy(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        StorePackage::destroy($args['id']);
        return $response->withStatus(204);
    }
}
