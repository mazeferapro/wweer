<?php

namespace App\Controllers;

use App\Models\ServerGroup;
use App\Models\ServerGroupServer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;

class ServerGroupController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = ServerGroup::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $serverGroups = $this->model::orderBy('order', 'asc')->with('servers')->get();
        foreach ($serverGroups as $serverGroup)
            $serverGroup->setRelation('servers', $serverGroup->servers->keyBy('id'));

        return $response->withJSON(['data' => $serverGroups]);
    }

    public function storeGroupServer(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        ServerGroupServer::create([
            'server_group_id' => $args['server_group_id'],
            'server_id' => $args['server_id']
        ]);

        return $response->withStatus(204);
    }

    public function destroyGroupServer(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        ServerGroupServer::where([
            'server_group_id' => $args['server_group_id'],
            'server_id' => $args['server_id']
        ])->delete();

        return $response->withStatus(204);
    }
}
