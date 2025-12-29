<?php

namespace App\Controllers;

use App\Models\StorePackageAction;
use App\Models\StorePackageActionExecution;
use App\Models\User;
use App\Services\GameIntegration;
use App\Services\Store;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Support\Collection;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;
use Slim\Http\ServerRequest;

/**
 * @deprecated 2.14.0
 */
class ServerApiController extends Controller
{
    private $idColumn;
    private $externalAccountSourceId;

    function getConnectionCheck(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute('server');

        return $response->withJSON([
            'status' => 'success',
            'settings' => [
                'ban_log' => $server->ban_log ?? false,
                'role_sync' => [
                    'receive' => $server->roleSyncReceive(),
                    'send' => $server->roleSyncSend(),
                    'create' => $server->roleSyncCreate(),
                ],
                'poll_interval' => $server->poll_interval ?? 0
            ]
        ]);
    }

    /**
     * Determine ID column used to map players to users based on the request object.
     */
    protected function determineIdColumn(ServerRequestInterface $request): void
    {
        $server = $request->getAttribute('server');
        $this->externalAccountSourceId = GameIntegration::getExternalAccountSourceId($server);

        $this->idColumn = $this->externalAccountSourceId === 'steam'
            ? 'steamid' : 'minecraft_uuid';
    }

    /**
     * Return a batch of structured user data for the game server to process.
     */
    public function postUsers(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $this->determineIdColumn($request);
        $userIds = explode(',', $request->getParam("{$this->idColumn}s"));
        $names = explode(',', urldecode((string) $request->getParam('names')));
        $server = $request->getAttribute('server');

        $actions = GameIntegration::getUserActions($server, $userIds, true);
        GameIntegration::updateUserDetails($server, $userIds, $names);

        $userData = $actions
            ->groupBy(function (array $action) {
                if ($action['type'] === 'roles')
                    return $action['payload']["player_{$this->externalAccountSourceId}_account_id"];

                return $action['legacy_api_mapping']["player_{$this->externalAccountSourceId}_account_id"];
            })
            ->map(function (Collection $actions, string $userId) use ($server) {
                $data = [$this->idColumn => $userId];

                if ($actions->contains(static fn (array $action) => ($action['type'] ?? null) === 'command' && ($action['legacy_api_mapping']['ban'] ?? false)))
                    return array_merge($data, ['banned' => true]);

                $roles = $actions->filter(
                    static fn (array $value) => $value['type'] === 'roles' &&
                        $value['payload']['exhaustive'] === true
                )->first()['payload'] ?? null;

                $packageActions = $actions->filter(
                    static fn (array $value) => $value['type'] !== 'roles' ||
                        $value['payload']['exhaustive'] === false
                )->groupBy('legacy_api_mapping.action_phase');

                if ($server->game === 'gmod')
                    $data = array_merge($data, ['perma_weapons' => []]);

                $packageMapClosure = Closure::fromCallable([$this, 'createPseudoPackage']);

                return array_merge($data, [
                    'banned' => false,
                    'roles' => $roles['grant'] ?? [],
                    'revoked_roles' => $roles['revoke'] ?? [],
                    'store_package_purchases' => [
                        'expiring' => ($packageActions[StorePackageAction::PHASE_EXPIRING] ?? new Collection())
                            ->map($packageMapClosure),
                        'unredeemed' => ($packageActions[StorePackageAction::PHASE_REDEEMABLE] ?? new Collection())
                            ->merge(($packageActions[StorePackageAction::PHASE_ACTIVE] ?? new Collection()))
                            ->map($packageMapClosure),
                    ]
                ]);
            });

        return $response->withJson(['users' => (object) $userData->toArray()]);
    }

    /**
     * Returns the given action formatted as a legacy store package.
     */
    protected function createPseudoPackage(array $action): array
    {
        ['type' => $type, 'payload' => $payload] = $action;
        ['action_phase' => $phase, 'package_name' => $packageName, "player_{$this->externalAccountSourceId}_account_id" => $userGameId] = $action['legacy_api_mapping'];

        $storePackage = ['name' => $packageName, 'commands' => [], 'expiry_commands' => [], 'role' => null];

        switch ($type) {
            case 'roles':
                $storePackage['role'] = ['ingame_equivalent' => $payload[$phase === StorePackageAction::PHASE_REDEEMABLE ? 'grant' : 'revoke'][0]];
                break;
            case 'glua':
                if (preg_match('/AddSpawnWeapon\((.*)\)/', $payload, $matches)) {
                    $tableName = "ember.perma_weapons['{$userGameId}']";
                    $storePackage['lua'] = "{$tableName} = {$tableName} or {};" . "table.insert({$tableName},{$matches[1]})";
                } else
                    $storePackage[$phase === StorePackageAction::PHASE_EXPIRING ? 'expiry_lua' : 'lua'] = $payload;
                break;
            case 'command':
                $storePackage[$phase === StorePackageAction::PHASE_EXPIRING ? 'expiry_commands' : 'commands'] = [$payload];

                // Escape unescaped single quotes.
                $escaped = preg_replace("/(?<!\\\\)'/", "\'", $payload);
                $storePackage['lua'] = "game.ConsoleCommand('" . $escaped . "\\n')";
                break;
            default:
                $storePackage['action'] = $action;
        }

        return ['store_package' => $storePackage];
    }

    /**
     * Flag a batch of users as successfully processed. Called by the game server after processing their data.
     */
    function postUsersProcessed(ServerRequest $request, ResponseInterface $response, array $args): ResponseInterface
    {
        if (!Store::enabled())
            return $response->withStatus(200);

        $this->determineIdColumn($request);
        $userIds = explode(',', $request->getParam("{$this->idColumn}s"));
        $serverID = $request->getAttribute('server')->id;

        $users = User::externalAccountLinked($this->externalAccountSourceId, $userIds)->get();

        foreach ($users as $user) {
            $purchases = $user->storePackagePurchases()
                ->whereHas(
                    'storePackage',
                    static fn ($query) => $query
                        ->where('server_id', $serverID)
                )
                ->withWhereHas(
                    'actionExecutions',
                    static fn ($query) => $query
                        ->where('status', StorePackageActionExecution::STATUS_PENDING)
                        ->where('created_at', '<=', $user->last_played)
                )
                ->get();

            foreach ($purchases as $purchase)
                foreach ($purchase->actionExecutions as $actionExecution)
                    $actionExecution->update([
                        'status' => StorePackageActionExecution::STATUS_SUCCEEDED,
                    ]);
        }

        return $response->withStatus(200);
    }

    /**
     * Called periodically by the game server to determine which players' data needs to be reprocessed.
     */
    function getUsersPoll(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $this->determineIdColumn($request);
        $userIds = explode(',', $request->getParam("{$this->idColumn}s"));
        $server = $request->getAttribute('server');

        $users = User::externalAccountLinked($this->externalAccountSourceId, $userIds)->where(function ($q) use ($server) {
            if ($server->roleSyncReceive()) {
                $roleClosure = static fn ($query) => $query->notExcludedFromServer($server)
                    ->where('created_at', '>=', $server->getLastPolledAt());

                $q->orWhereHas('roles', $roleClosure)->orWhereHas('revokedRoles', $roleClosure);
            }

            $q->orWhereHas('bans', static fn ($query) => $query->active()->server($server));
        })->get();

        $userIdsToPost = $users->toBase()->map(
            fn (User $user) => $user->getExternalAccountId($this->externalAccountSourceId)
        );

        if (Store::enabled())
            DB::transaction(function () use ($server, $userIds, $userIdsToPost) {
                $actions = Store::getUserPackageActions($server, $userIds);
                foreach ($actions as $action) {
                    if ($action['legacy_api_mapping']['action_phase'] !== StorePackageAction::PHASE_ACTIVE)
                        StorePackageActionExecution::find($action['execution_id'])
                            ->update(['status' => StorePackageActionExecution::STATUS_QUEUED]);

                    $userIdsToPost->add($action['legacy_api_mapping']["player_{$this->externalAccountSourceId}_account_id"]);
                }
            });

        $server->touchPoll();

        return $response->withJSON([
            'status' => 'success',
            'users' => $userIdsToPost->unique()->toArray(),
        ]);
    }

    function postUserBan(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getParams();
        $this->determineIdColumn($request);
        $server = $request->getAttribute('server');

        GameIntegration::banUser(
            $server,
            $args['id'],
            isset($params['global']),
            $params['expiry_minutes'] ?? -1,
            $params['reason'] ?? null,
            $params["admin_{$this->idColumn}"] ?? null
        );

        return $response->withJSON(['status' => 'success']);
    }

    function deleteUserBan(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute('server');

        $success = GameIntegration::unbanUser($server, $args['id']);

        return $response->withJSON(['status' => $success ? 'success' : 'failure']);
    }

    function postUserRole(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute('server');
        $role = $request->getParam('role');

        if (empty($role))
            return $response->withJSON(['status' => 'failure']);

        GameIntegration::grantUserRole(
            $server,
            $args['id'],
            $role
        );

        return $response->withJSON(['status' => 'success']);
    }

    function deleteUserRole(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute('server');
        ['id' => $userId, 'ingame_equivalent' => $role] = $args;

        GameIntegration::revokeUserRole(
            $server,
            $userId,
            $role
        );

        return $response->withJSON(['status' => 'success']);
    }

    /**
     * A role sync method used by game servers which only support a single group per player.
     */
    function postUserGroup(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute('server');

        $group = $request->getParam('group');
        if ($group === 'user') $group = null;

        GameIntegration::setUserPrimaryRole(
            $server,
            $args['id'],
            $group
        );

        return $response->withJSON(['status' => 'success']);
    }

    /**
     * A token-based account linking method for games which don't provide OAuth.
     */
    function postUserLink(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute('server');
        $token = $request->getParam('token');

        if (empty($token))
            return $response->withJSON(['status' => 'failure']);

        $success = GameIntegration::mergeUser($server, $args['id'], $token);

        return $response->withJSON(['status' => $success ? 'success' : 'failure']);
    }
}
