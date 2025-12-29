<?php

namespace App\Controllers;

use App\Controllers\ApiResourceController;
use App\Models\AuditLog;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;

class AuditLogController extends ApiResourceController
{
    public function __construct(ContainerInterface $container)
    {
        parent::__construct($container);
        $this->model = AuditLog::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getQueryParams();
        $filter = $params['filter'] ?? null;

        $data = $this->model::with(['user.role', 'auditableUser.role'])->where(function ($query) use ($filter) {
            if ($filter === null)
                return;

            $query->where('auditable_id', 'like', "%{$filter}%")
                ->orWhere('auditable_type', 'like', "%{$filter}%")
                ->orWhere('event', 'like', "%{$filter}%")
                ->orWhere('attributes_original', 'like', "%{$filter}%")
                ->orWhere('attributes', 'like', "%{$filter}%")
                ->orWhereHas('user', function ($query) use ($filter) {
                    $query->where('name', 'like', "%{$filter}%");
                })->orWhereHas('auditableUser', function ($query) use ($filter) {
                    $query->where('name', 'like', "%{$filter}%");
                });
        })->orderBy('id', 'DESC')->paginate($params['perPage'] ?? 10, ['*'], 'page', $params['targetPage'] ?? 1);

        return $response->withJSON($data);
    }

    public function destroy(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $this->model::truncate();
        return $response->withStatus(204);
    }
}
