<?php

namespace App\Services;

use Ahc\Jwt\JWT;
use Ahc\Jwt\JWTException;
use App\Models\Ban;
use App\Models\Role;
use App\Models\User;
use App\Models\Server;
use App\Models\ServerGroup;
use App\Models\StorePackageActionExecution;
use App\Models\UserRevokedRole;
use App\Models\UserRole;
use Carbon\Carbon;
use Exception;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class GameIntegration
{
    public const POLL_INTERVAL_FALLBACK = 20;

    /**
     * @var callable[]
     */
    protected static $serverActionCallbacks = [];

    /**
     * @var callable[]
     */
    protected static $userActionCallbacks = [];

    /**
     * Registers a callback returning actions
     * to be executed on the given server.
     *
     * @param callable(Server $server): Collection $callback
     */
    public static function registerServerActionCallback(callable $callback): void
    {
        static::$serverActionCallbacks[] = $callback;
    }

    /**
     * Registers a callback returning actions pertaining to
     * the given users to be executed on the given server.
     *
     * @param callable(Server $server, array $externalAccountIds, bool $usersConnecting): Collection $callback
     */
    public static function registerUserActionCallback(callable $callback): void
    {
        static::$userActionCallbacks[] = $callback;
    }

    /**
     * Returns the identifier of the given server's external account source.
     *
     * Used to map game server players to users.
     */
    public static function getExternalAccountSourceId(Server $server): string
    {
        $game = $server->getGame();

        if (!isset($game))
            throw new Exception(
                'Unable to determine account source.'
                    . " Server \"{$server->name}\" is not associated with a game."
            );

        return $game::getAccountSourceId();
    }

    /**
     * Creates user records or updates the last played timestamp & name.
     */
    public static function updateUserDetails(Server $server, array $externalAccountIds, array $names): void
    {
        foreach ($externalAccountIds as $index => $externalAccountId) {
            $userAttributes = ['last_played' => Carbon::now()];
            if (array_key_exists($index, $names) && !empty($names[$index]))
                $userAttributes['name'] = $names[$index];

            $user = static::resolveUser($server, $externalAccountId, true);
            $user->update($userAttributes);
        }
    }

    /**
     * Returns actions to be executed on the given server.
     */
    public static function getServerActions(Server $server): Collection
    {
        $actions = new Collection();

        if ($server->getIntegrationSettingsUpdatedAt()->greaterThan($server->getLastPolledAt()))
            $actions->push(static::getSettingsAction($server));

        foreach (static::$serverActionCallbacks as $callback)
            $actions->push(...$callback($server));

        return $actions;
    }

    /**
     * Returns actions pertaining to the given users to be executed on the given server.
     */
    public static function getUserActions(Server $server, array $externalAccountIds, bool $usersConnecting = true): Collection
    {
        $externalAccountSourceId = static::getExternalAccountSourceId($server);

        $actions = new Collection();

        $userAttributeClosureFactory = static fn (array $externalAccountIds) => static fn ($query) => $query
            ->externalAccountLinked($externalAccountSourceId, $externalAccountIds);

        $bans = Ban::active()
            ->server($server)
            ->withWhereHas('offender', $userAttributeClosureFactory($externalAccountIds))
            ->get()
            ->unique('offender_user_id');

        foreach ($bans as $ban)
            $actions->push(
                [
                    'type' => 'command',
                    'payload' => $server->getConsoleCommand('kick', $ban->offender, $ban->reason ?? 'banned'),
                    /** @deprecated 2.14.0 */
                    'legacy_api_mapping' => [
                        "player_{$externalAccountSourceId}_account_id" =>  $ban->offender->getExternalAccountId($externalAccountSourceId),
                        'ban' => true,
                    ],
                ]
            );

        /** @var Collection */
        $offenderExternalAccountIds = $bans->map(static fn (Ban $ban) => $ban->offender->getExternalAccountId($externalAccountSourceId));
        $externalAccountIds = array_filter($externalAccountIds, static fn (string $id) => $offenderExternalAccountIds->doesntContain($id));
        $userAttributeClosure = $userAttributeClosureFactory($externalAccountIds);

        foreach (static::$userActionCallbacks as $callback)
            $actions->push(...$callback($server, $externalAccountIds, $usersConnecting));

        if ($server->roleSyncReceive() || ($server->roleSyncSend() && $usersConnecting)) {
            $roleMapClosure = static fn (UserRole $userRole) => [
                $userRole->user->getExternalAccountId($externalAccountSourceId) => $userRole->role->ingame_equivalent
            ];

            $roleQueryClosure = static function ($query) use ($server, $usersConnecting): void {
                $query->whereHas('role', static fn (Builder $query) => $query->notExcludedFromServer($server));

                if (!$usersConnecting)
                    $query->where('created_at', '>=', $server->getLastPolledAt());
            };

            // Current roles are required for (one-way) role sync in either direction;
            //   send:    used to determine if and which in-game roles need to be sent
            //   receive: the roles are granted in-game.
            $roles = UserRole::withWhereHas('user', $userAttributeClosure)
                ->where($roleQueryClosure)
                ->with('role')
                ->get()
                ->sortBy('role.order')
                ->mapToGroups($roleMapClosure);

            // Revoked roles are respected only when this API is the source of truth.
            $revokedRoles = !$server->roleSyncReceive() ? new Collection() :
                UserRevokedRole::withWhereHas('user', $userAttributeClosure)
                ->where($roleQueryClosure)
                ->with('role')
                ->get()
                ->sortBy('role.order')
                ->mapToGroups($roleMapClosure);

            foreach ($externalAccountIds as $externalAccountId)
                if ($usersConnecting || $roles->has($externalAccountId) || $revokedRoles->has($externalAccountId))
                    $actions->push([
                        'type' => 'roles',
                        'payload' => [
                            "player_{$externalAccountSourceId}_account_id" => $externalAccountId,
                            'grant' => $roles->get($externalAccountId, []),
                            'revoke' => $revokedRoles->get($externalAccountId, []),
                            'exhaustive' => $usersConnecting,
                        ],
                    ]);
        }

        return $actions;
    }

    /**
     * Returns the settings for the given server formatted as an action.
     */
    public static function getSettingsAction(Server $server): array
    {
        return [
            'type' => 'settings',
            'payload' => [
                'ban_log' => $server->ban_log ?? false,
                'poll_interval_seconds' => isset($server->poll_interval) && $server->poll_interval > 0 ?
                    $server->poll_interval : static::POLL_INTERVAL_FALLBACK,
                'role_sync' => [
                    'receive' => $server->roleSyncReceive(),
                    'send' => $server->roleSyncSend(),
                    'create' => $server->roleSyncCreate(),
                ],
            ]
        ];
    }

    /**
     * Updates the status of the given action execution
     * and stores the error message, if any.
     */
    public static function setActionExecutionStatus(string $actionExecutionId, bool $success, ?string $error): bool
    {
        return StorePackageActionExecution::findOrFail($actionExecutionId)
            ->update([
                'status' => $success ?
                    StorePackageActionExecution::STATUS_SUCCEEDED :
                    StorePackageActionExecution::STATUS_FAILED,
                'error' => $error,
            ]);
    }

    /**
     * Bans the user corresponding to the given identifier.
     */
    public static function banUser(Server $server, string $offenderExternalAccountId, bool $global = false, int $durationInMinutes = -1, ?string $reason = null, ?string $adminExternalAccountId = null): Ban
    {
        $offender = static::resolveUser($server, $offenderExternalAccountId, true);

        if (!empty($adminExternalAccountId))
            $admin = static::resolveUser($server, $adminExternalAccountId, true);

        $scope = $global ? Ban::SCOPE_GLOBAL : Ban::SCOPE_SERVER;
        $serverGroup = $server->defaultBanServerGroup;

        // Constrain the ban scope to "server" if the offender cannot be targeted.
        if (isset($admin) && !$admin->canTarget($offender))
            $scope = Ban::SCOPE_SERVER;

        if (isset($serverGroup) && $scope === Ban::SCOPE_SERVER)
            $scope = Ban::SCOPE_SERVER_GROUP;

        return $offender->ban(
            $scope,
            $durationInMinutes,
            $reason,
            $server,
            $admin ?? null,
            $scope === Ban::SCOPE_SERVER_GROUP
                ? $serverGroup : null
        );
    }

    /**
     * Unbans the user corresponding to the given identifier from the given server.
     *
     * This ends all bans of the user which apply on the server,
     * possibly including bans which also apply elsewhere.
     *
     * If no bans are enforced on the server and ban logging is enabled,
     * this ends all bans which would apply with the "server" scope.
     */
    public static function unbanUser(Server $server, string $offenderExternalAccountId): bool
    {
        $offender = static::resolveUser($server, $offenderExternalAccountId);

        if (!$offender)
            return false;

        $scopeOverride = ($server->ban_log && $server->ban_scope === Server::BAN_SCOPE_NONE)
            ? Server::BAN_SCOPE_SERVER : null;

        return $offender->bans()
            ->active()
            ->server($server, $scopeOverride)
            ->chunk(50, static fn (EloquentCollection $bans) => $bans
                ->each(static fn (Ban $ban) => $ban->update(['expires' => Carbon::now()])));
    }

    /**
     * Adds the role corresponding to its namesake equivalent in the given game server
     * to the user corresponding to the given identifier.
     */
    public static function grantUserRole(Server $server, string $externalAccountId, string $roleIngameEquivalent): bool
    {
        $user = static::resolveUser($server, $externalAccountId, true);
        $role = static::resolveRole($server, $roleIngameEquivalent);

        if (!$user || !$role)
            return false;

        return $user->addRole($role->getKey());
    }

    /**
     * Removes the role corresponding to its namesake equivalent in the given game server
     * from the user corresponding to the given identifier.
     */
    public static function revokeUserRole(Server $server, string $externalAccountId, string $roleIngameEquivalent): bool
    {
        $user = static::resolveUser($server, $externalAccountId, true);
        $role = static::resolveRole($server, $roleIngameEquivalent, false);

        if (!$user || !$role)
            return false;

        return $user->removeRole($role->rid);
    }

    /**
     * Gets the primary role of the user corresponding to the given identifier.
     *
     * Used for role sync by game servers which support only a single role equivalent per player.
     */
    public static function getUserPrimaryRole(Server $server, string $externalAccountId): ?string
    {
        $user = static::resolveUser($server, $externalAccountId);

        if (!$user)
            return null;

        return $user->role()
            ->notExcludedFromServer($server)
            ->first()
            ->ingame_equivalent ?? null;
    }

    /**
     * Sets the primary role of the user corresponding to the given identifier
     * as the role corresponding to its namesake equivalent in the given game server.
     *
     * Removes those of the user's roles above in hierarchy which apply on the game server.
     *
     * Used for role sync by game servers which support only a single role equivalent per player.
     */
    public static function setUserPrimaryRole(Server $server, string $externalAccountId, ?string $roleIngameEquivalent): bool
    {
        $user = static::resolveUser($server, $externalAccountId, true);

        if (!$user)
            return false;

        if (!empty($roleIngameEquivalent)) {
            $primaryRole = static::resolveRole($server, $roleIngameEquivalent);
            if ($primaryRole) $user->addRole($primaryRole->getKey());
        }

        $rolesAbovePrimary = Role::disableCache()
            ->notExcludedFromServer($server)
            ->above($primaryRole ?? null)
            ->get();

        $user->removeRoles($rolesAbovePrimary);

        return true;
    }

    /**
     * Returns an opaque token used to authorize
     * merging a user to the given target user.
     */
    public static function getMergeToken(User $targetUser): string
    {
        return static::getJwt()
            ->encode(['auth_user_id' => $targetUser->id]);
    }

    /**
     * Merges the user corresponding to the given identifier
     * with the target user decoded from the token.
     *
     * The source user is removed upon merging.
     *
     * Used to link accounts for games which don't provide OAuth.
     */
    public static function mergeUser(Server $server, string $externalAccountId, string $token): bool
    {
        $sourceUser = static::resolveUser($server, $externalAccountId);

        try {
            $payload = static::getJwt()->decode($token);
        } catch (JWTException $exception) {
            return false;
        }

        $externalAccountSourceId = static::getExternalAccountSourceId($server);
        $targetUser = User::find($payload['auth_user_id'] ?? null);

        if (!$targetUser)
            return false;

        return $sourceUser->merge($targetUser, $externalAccountSourceId);
    }

    protected static function getJwt(): JWT
    {
        return Container::getInstance()
            ->get(JWT::class);
    }

    /**
     * Resolves the given in-game identifier into a User model instance.
     */
    protected static function resolveUser(Server $server, string $externalAccountId, bool $create = false): ?User
    {
        $externalAccountSourceId = static::getExternalAccountSourceId($server);

        $user = User::externalAccountLinked($externalAccountSourceId, $externalAccountId)->first();

        if ($create && !$user) {
            $user = User::create();
            $user->linkExternalAccount($externalAccountSourceId, $externalAccountId);
        }

        return $user;
    }

    /**
     * Resolves the given in-game role name into a Role model instance.
     */
    protected static function resolveRole(Server $server, string $ingameEquivalent, bool $create = true): ?Role
    {
        $role = Role::disableCache()->notExcludedFromServer($server)
            ->where(['ingame_equivalent' => $ingameEquivalent])->first();

        if (!$role && $create && $server->role_sync_create)
            $role = static::createCorrespondingRole($ingameEquivalent, $server);

        return $role;
    }

    /**
     * Creates a role corresponding to its namesake equivalent in a game server and excludes it from other server groups.
     */
    protected static function createCorrespondingRole(string $ingameName, Server $server): Role
    {
        $role = Role::updateOrCreate(
            ['name' => ucfirst($ingameName) . ' - ' . $server->name],
            ['ingame_equivalent' => $ingameName]
        );

        $serverGroupsComplement = ServerGroup::whereNotIn('id', $server->groups()->pluck('id'))->get();
        foreach ($serverGroupsComplement as $serverGroup)
            $serverGroup->excludeRole($role);

        $role->flushCache();

        return $role;
    }
}
