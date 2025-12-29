<?php

namespace App\Controllers;

use App\Models\Ban;
use App\Models\Server;
use App\Models\ServerGroup;
use App\Models\Setting;
use App\Models\User;
use App\Services\Auth;
use Carbon\Carbon;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpForbiddenException;
use Slim\Http\Response;

class BanController extends ApiResourceController
{
    protected Auth $auth;

    public function __construct(Auth $auth, ContainerInterface $container)
    {
        $this->auth = $auth;
        $this->container = $container;
        $this->model = Ban::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getQueryParams();

        $visibility = Setting::getByCategory('general')
            ->get('ban_list_visibility');

        if (
            $visibility !== 'public' &&
            !($visibility === 'hidden' &&
                $this->auth->check() &&
                ($this->auth->canBan() ||
                    $this->auth->isAdmin() ||
                    (isset($params['offender_user_id']) &&
                        $this->auth->id() === (int) $params['offender_user_id']))
            )
        )
            throw new HttpForbiddenException($request);

        if (isset($params['offender_user_id'])) {
            $bans = Ban::where('offender_user_id', '=', $params['offender_user_id'])->orderBy('id', 'DESC');
        } else if (!empty($params['filter_user_name'])) {
            $bans = Ban::whereHas('offender', function ($query) use ($params) {
                $query->where('name', 'like', "%{$params['filter_user_name']}%");
            })
                ->orWhereHas('admin', function ($query) use ($params) {
                    $query->where('name', 'like', "%{$params['filter_user_name']}%");
                })
                ->orderBy('id', 'DESC');
        } else {
            $bans = Ban::orderBy('id', 'DESC');
        }

        $bans = $bans->with(['offender.role', 'admin.role', 'server', 'serverGroup'])
            ->paginate($params['perPage'] ?? 10, ['*'], 'page', $params['targetPage'] ?? 1);

        $bans->append('expired');

        return $response->withJSON($bans);
    }

    public function store(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getParsedBody();

        $offender = User::with('role')->find($params['offender_user_id']);

        if (isset($offender) && !$this->auth->user()->canTarget($offender))
            throw (new HttpForbiddenException($request))
                ->setDescription('cannot_target_user_description');

        $scope = $params['scope'] ?? Ban::SCOPE_GLOBAL;
        $serverId = $params['server_id'] ?? null;
        $serverGroupId = $params['server_group_id'] ?? null;

        if (
            !in_array($scope, [
                Ban::SCOPE_GLOBAL,
                Ban::SCOPE_SERVER,
                Ban::SCOPE_SERVER_GROUP,
                Ban::SCOPE_WEB
            ]) ||
            ($scope === Ban::SCOPE_SERVER && (!$serverId || $serverGroupId)) ||
            ($scope === Ban::SCOPE_SERVER_GROUP && !$serverGroupId)
        )
            throw (new HttpBadRequestException($request));

        Ban::create([
            'scope' => $scope,
            'server_id' => $serverId,
            'server_group_id' => $serverGroupId,
            'offender_user_id' => $params['offender_user_id'],
            'created' => Carbon::now(),
            'expires' => $params['length'] != 0 ? Carbon::now()->addMinutes($params['length']) : null,
            'reason' => $params['reason'],
            'admin_user_id' => $this->auth->id()
        ]);

        return $response->withStatus(204);
    }

    public function show(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = $this->auth->canBan() ? [
            'servers' => Server::orderBy('order', 'asc')->get(),
            'server_groups' => ServerGroup::orderBy('order', 'asc')->get()
        ] : [];

        return $this->view->render($response, 'bans.twig', $data);
    }

    public function unban(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $ban = Ban::findOrFail($args['id']);
        $now = Carbon::now();

        if (is_null($ban->expires) || $ban->expires->gt($now))
            $ban->update(['expires' => $now]);

        return $response->withStatus(204);
    }
}
