<?php

namespace App\Controllers;

use App\Controllers\Controller;
use App\Models\BaseModel;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;
use Slim\Http\ServerRequest;

abstract class ApiResourceController extends Controller
{
    /** @var BaseModel */
    protected $model;

    /**
     * @deprecated 2.11.0
     * @var string[]
     */
    protected $columns;

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        return $response->withJSON([
            'data' => $this->model::orderBy('order', 'asc')->get()
        ]);
    }

    public function store(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $data = $this->model::create(
            $this->columnValues($request, $args)
        );

        return $response->withStatus(201)
            ->withJSON(['data' => $data]);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $this->model::updateOrCreate(
            [(new $this->model)->getKeyName() => $args['id']],
            $this->columnValues($request, $args)
        );

        return $response->withStatus(204);
    }

    public function destroy(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $this->model::destroy($args['id']);

        return $response->withStatus(204);
    }

    public function reorder(ServerRequest $request, ResponseInterface $response, array $args): ResponseInterface
    {
        foreach ($request->getParam('order') as $id => $order)
            $this->model::find($id)
                ->update(['order' => $order]);

        return $response->withStatus(204);
    }

    protected function columnValues(ServerRequest $request, array $args = []): array
    {
        $values = [];

        foreach ((new $this->model)->getFillable() ?: $this->columns as $column) {
            $value = $request->getParam($column);
            $values[$column] = empty($value) ? ($args[$column] ?? null) : $value;
        }

        return $values;
    }
}
