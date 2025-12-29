<?php

namespace App\Controllers;

use App\Models\StoreSale;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;

class StoreSaleController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = StoreSale::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        return $response->withJSON(['data' => StoreSale::with('discountables')->orderBy('order')->get()]);
    }
}
