<?php

namespace App\Controllers;

use App\Models\StorePackageCategory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;

class StorePackageCategoryController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = StorePackageCategory::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $serverId = $request->getQueryParams()['server_id'] ?? null;

        $data = StorePackageCategory::when(!empty($serverId), function ($query) use ($serverId) {
            $query->where('server_id', $serverId);
        })->orderBy('order');

        return $response->withJSON(['data' => $data->get()]);
    }
}
