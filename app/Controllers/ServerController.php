<?php

namespace App\Controllers;

use App\Controllers\ApiResourceController;
use App\Controllers\Traits\FiltersQueries;
use App\Http\Resources\ServerResource;
use App\Models\Server;
use App\Models\StorePackage;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Http\Response;
use Slim\Http\ServerRequest;

class ServerController extends ApiResourceController
{
    use FiltersQueries;

    public function __construct(ContainerInterface $container)
    {
        parent::__construct($container);

        $this->model = Server::class;

        $this->allowedFilters = [
            'id',
            'name',
            'game',
            'image',
            'visible',
            'featured',
        ];
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $servers = $this->applyFilters(
            Server::orderBy('order', 'asc'),
            $request
        )->get();

        if (array_key_exists('query', $request->getQueryParams()))
            $servers = Server::queryServers($servers);

        if ($canManage = $this->auth->hasPermission('servers_manage'))
            $servers->each->makeVisible((new $this->model)->getHidden());
        else
            $servers = $servers->filter(static fn (Server $server) => $server->visible)->values();

        return $response->withJSON([
            'data' => $canManage ? $servers->toArray()
                : ServerResource::collection($servers),
        ]);
    }

    public function store(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $data = $this->model::create($this->columnValues($request));
        $data->makeVisible((new $this->model)->getHidden());

        return $response->withStatus(201)
            ->withJSON(['data' => $data]);
    }

    public function destroy(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        /** @var Response */
        $response = $response;

        if (StorePackage::where('server_id', $args['id'])->exists())
            throw (new HttpBadRequestException($request))
                ->setDescription('error_dependent_store_package');

        Server::destroy($args['id']);

        return $response->withStatus(204);
    }

    public function rcon(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        /** @var Server */
        $server = Server::findOrFail($args['id']);
        $command = $request->getParam('command');

        if (empty($command))
            throw (new HttpBadRequestException($request))
                ->setDescription('A command is required.');

        return $response->withJSON(
            $server->rconCommand($command)
        );
    }
}
