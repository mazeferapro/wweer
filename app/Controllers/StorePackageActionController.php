<?php

namespace App\Controllers;

use App\Models\StorePackageAction;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;

class StorePackageActionController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = StorePackageAction::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $data = StorePackageAction::where(['store_package_id' => $args['store_package_id']])
            ->get();

        return $response->withJSON(['data' => $data]);
    }
}
