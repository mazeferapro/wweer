<?php

namespace App\Models;

use App\Events\User\Merged;
use App\Events\UserSaved;
use App\Events\UserSaving;
use Brick\Math\BigInteger;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Container\Container;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Psr\Log\LoggerInterface;

/**
 * @method static \Illuminate\Database\Eloquent\Builder|static externalAccountLinked(string $sourceId, null|array|string $externalAccountId)
 */
class User extends BaseModel
{
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
    protected $appends = ['status'];
    protected $dates = ['created', 'last_online', 'last_played'];
    protected $dispatchesEvents = [
        'saved' => UserSaved::class,
        'saving' => UserSaving::class,
    ];
    public $ignoreSavingEvent;
    protected $auditIgnored = ['last_online', 'last_played'];
    protected $webhookIgnored = ['last_online', 'last_played'];

    protected $with = ['externalAccounts'];

    /**
     * @var callable[]
     */
    static $avatarSources = [];

    /**
     * @param bool $isActor Whether to return records where this user is the actor 
     *                      rather than associated with the auditable resource.
     */
    public function auditLogs(bool $isActor = true)
    {
        if ($isActor)
            return $this->hasMany(AuditLog::class);

        return $this->hasMany(AuditLog::class, 'auditable_user_id');
    }

    public function externalAccounts()
    {
        return $this->hasMany(UserExternalAccount::class, 'user_id');
    }

    /**
     * The primary role of this user.
     */
    public function role()
    {
        return $this->hasOneThrough(Role::class, UserRole::class, 'user_id', 'rid', 'id', 'rid')->orderBy('order');
    }

    /**
     * @deprecated
     */
    public function group()
    {
        return $this->role();
    }

    public function userRoles()
    {
        return $this->hasMany(UserRole::class, 'user_id', 'id');
    }

    public function roles()
    {
        return $this->hasManyThrough(Role::class, UserRole::class, 'user_id', 'rid', 'id', 'rid')->orderBy('order');
    }

    public function userRevokedRoles()
    {
        return $this->hasMany(UserRevokedRole::class, 'user_id', 'id');
    }

    public function revokedRoles()
    {
        return $this->hasManyThrough(Role::class, UserRevokedRole::class, 'user_id', 'rid', 'id', 'rid');
    }

    public function bans()
    {
        return $this->hasMany(Ban::class, 'offender_user_id', 'id');
    }

    public function issuedBans()
    {
        return $this->hasMany(Ban::class, 'admin_user_id', 'id');
    }

    public function storePackagePurchases()
    {
        return $this->hasMany(StorePackagePurchase::class);
    }

    public function storePayments()
    {
        return $this->hasMany(StorePayment::class);
    }

    /**
     * Grants the role with the given ID to the user.
     */
    public function addRole(int $roleId): bool
    {
        $attributes = ['user_id' => $this->id, 'rid' => $roleId];

        return UserRole::firstOrCreate($attributes) &&
            UserRevokedRole::where($attributes)->delete();
    }

    public function removeRoles(Collection $roles)
    {
        $userRoles = UserRole::where('user_id', $this->id)->whereIn('rid', $roles->pluck('rid'));
        foreach ($userRoles->get() as $role) {
            UserRevokedRole::firstOrCreate(['user_id' => $this->id, 'rid' => $role->rid]);
        }
        return $userRoles->delete();
    }

    /**
     * Revokes the role with the given ID from the user.
     */
    public function removeRole(int $roleId): bool
    {
        $attributes = ['user_id' => $this->id, 'rid' => $roleId];

        return UserRole::where($attributes)->delete() &&
            UserRevokedRole::firstOrCreate($attributes);
    }

    public function isLicensee(): bool
    {
        return $this->getExternalAccountId('steam') ===
            (string) BigInteger::of(0x0110000100000000)
                ->xor(\LICENSEE_STEAMID_CIPHER);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasPermission('auth_super_admin');
    }

    public function isAdmin(): bool
    {
        return $this->hasPermission('auth_admin');
    }

    /**
     * Scope a query to only include users banned with the provided ban scopes.
     */
    public function scopeBanned(Builder $query, array $banScopes = ['global', 'web'], bool $invert = false): Builder
    {
        return $query->{!$invert ? 'whereHas' : 'whereDoesntHave'}(
            'bans',
            static fn (Builder $query) =>
            $query->whereIn('scope', $banScopes)
                ->where(
                    static fn (Builder $query) =>
                    $query->whereRaw('expires > NOW()')
                        ->orWhereNull('expires')
                )
        );
    }

    /**
     * Scope a query to only include users not banned with the provided ban scopes.
     */
    public function scopeNotBanned(Builder $query, array $banScopes = ['global', 'web']): Builder
    {
        return $this->scopeBanned($query, $banScopes, true);
    }

    /**
     * Returns whether the user is banned with the "global" or "web" scope.
     */
    public function isBannedFromWeb(): bool
    {
        return $this->where('id', $this->id)
            ->banned(['global', 'web'])
            ->exists();
    }

    protected function permissions(): Builder
    {
        $permissions = RolePermission::where('type', 'allow');

        if ($this->isBannedFromWeb())
            return $permissions->where('subject', 'banned');

        return $permissions->where(function ($query) {
            $query->whereIn('rid', $this->roles->pluck('rid'))
                ->orWhere('subject', 'everyone');
        });
    }

    /**
     * Returns a collection of the user's permissions.
     * 
     * Note that all permissions aren't necessarily
     * explicitly returned for super admins.
     */
    public function getPermissions(): Collection
    {
        return $this->permissions()->get()->pluck('name');
    }

    /**
     * Returns whether the user has the given permission.
     */
    public function hasPermission(string $name): bool
    {
        if ($this->isLicensee())
            return true;

        return $this->permissions()->where(
            static fn ($query) => $query
                ->where('name', $name)
                ->orWhere('name', 'auth_super_admin')
        )->exists();
    }

    /**
     * Scope a query to only include users bearing the given permission.
     *
     * Note: super admin and licensee status is ignored.
     */
    public static function scopeHasPermission(Builder $query, string $permission): Builder
    {
        $permissionAttributes = ['name' => $permission, 'type' => 'allow'];

        $permissionExistsClosureFactory =
            static fn (string $subject) =>
            static fn (QueryBuilder $query) =>
            $query->select('name')
                ->from((new RolePermission())->getTable())
                ->where('subject', $subject)
                ->where($permissionAttributes);

        return static::where(
            static fn (Builder $query) =>
            $query->banned()
                ->whereExists($permissionExistsClosureFactory('banned'))
        )->orWhere(
            static fn (Builder $query) =>
            $query->notBanned()
                ->where(
                    static fn (Builder $query) =>
                    $query->whereHas(
                        'roles',
                        static fn ($query) => $query->whereHas(
                            'permissions',
                            static fn ($query) => $query->where($permissionAttributes)
                        )
                    )
                        ->orWhereExists($permissionExistsClosureFactory('everyone'))
                )
        );
    }

    /**
     * Returns whether this user can target the given user.
     */
    public function canTarget(User $other): bool
    {
        if ($this->isSuperAdmin())
            return true;

        return ($this->role->order ?? \PHP_INT_MAX) < ($other->role->order ?? \PHP_INT_MAX);
    }

    public function credits()
    {
        return $this->hasOne(StoreCredit::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_id')->orderBy('nid', 'DESC');
    }

    public function notify(string $type, ?array $metadata = null)
    {
        return $this->notifications()->create([
            'type' => $type,
            'json' => $metadata,
        ]);
    }

    public function unread_notifications()
    {
        return $this->notifications()->where('read', NULL);
    }

    public function ban(string $scope = 'web', int $durationInMinutes = 0, ?string $reason = null, ?Server $server = null, ?User $admin = null, ?ServerGroup $serverGroup = null)
    {
        return Ban::create([
            'scope' => $scope,
            'offender_user_id' => $this->id,
            'expires' => $durationInMinutes > 0 ? Carbon::now()->addMinutes($durationInMinutes) : null,
            'reason' => $reason,
            'server_id' => $server->id ?? null,
            'server_group_id' => $serverGroup->id ?? null,
            'admin_user_id' => $admin->id ?? null,
        ]);
    }

    /**
     * @deprecated 2.13.0
     */
    public static function firstOwner()
    {
        return self::externalAccountLinked('steam', (string) BigInteger::of(0x0110000100000000)->xor(\LICENSEE_STEAMID_CIPHER))->first();
    }

    /**
     * Scope a query to only include users which are linked
     * with an account from the specified source,
     * optionally matching the given ID(s).
     *
     * @param null|array|string $externalAccountId
     */
    public static function scopeExternalAccountLinked(Builder $query, string $sourceId, $externalAccountId = null): void
    {
        $query->whereHas('externalAccounts', static function (Builder $query) use ($sourceId, $externalAccountId) {
            $query->where('source_id', $sourceId);

            if (isset($externalAccountId)) {
                if (is_array($externalAccountId)) {
                    $query->whereIn('external_account_id', $externalAccountId);
                } else {
                    $patternSearch = str_contains($externalAccountId, '%');
                    $operator = $patternSearch ? 'like' : '=';

                    $query->where('external_account_id', $operator, $externalAccountId);
                }
            }
        });
    }

    /**
     * Returns the mapping between this user and an account
     * from the specified source, if linked.
     */
    public function getExternalAccount(string $sourceId): ?UserExternalAccount
    {
        return $this->externalAccounts
            ->firstWhere('source_id', $sourceId) ?? null;
    }

    /**
     * Associates this user with the specified external account.
     */
    public function linkExternalAccount(string $sourceId, string $externalAccountId): UserExternalAccount
    {
        $externalAccount = $this->externalAccounts()->create([
            'source_id' => $sourceId,
            'external_account_id' => $externalAccountId,
        ]);

        $this->externalAccounts->add($externalAccount);

        return $externalAccount;
    }

    /**
     * Returns this user's ID from the specified source
     * if such external account is linked.
     */
    public function getExternalAccountId(string $sourceId): ?string
    {
        return $this->getExternalAccount($sourceId)
            ->external_account_id ?? null;
    }

    /**
     * Returns this user's profile information from Steam.
     */
    public function getSteamAttribute(): ?object
    {
        if (!$this->getExternalAccount('steam'))
            return null;

        self::cacheSteamProfiles(collect([$this]));

        $container = Container::getInstance();
        $cache = $container->get(CacheRepository::class);

        return (object) $cache->get("users:external_accounts:steam:profiles:{$this->steamid64}");
    }

    /**
     * Returns the numerical representation of the user's SteamID.
     */
    public function getSteamid64Attribute()
    {
        return $this->getExternalAccountId('steam');
    }

    public function getSteamidAttribute()
    {
        return $this->steamid64;
    }

    /**
     * Returns the textual representation of the user's SteamID.
     */
    public function getSteamid2Attribute()
    {
        if (!$this->steamid64)
            return null;

        return 'STEAM_0:' . ($this->steamid64 % 2) . ':' . ($this->steamid64 - (0x0110000100000000 + ($this->steamid64 % 2))) / 2;
    }

    /**
     * Returns the user's "unique" ID for Garry's Mod.
     */
    public function getUniqueidAttribute()
    {
        if (!$this->steamid2)
            return null;

        return crc32("gm_{$this->steamid2}_gm");
    }

    public function getDiscordidAttribute()
    {
        return $this->getExternalAccountId('discord');
    }

    /**
     * Registers a callable which returns an avatar URL for a given user.
     * 
     * @param callable(User $user): ?string $callable
     */
    public static function registerAvatarSource(string $identifier, callable $callable): void
    {
        static::$avatarSources[$identifier] = $callable;
    }

    public function getAvatarAttribute($value)
    {
        if (!empty($value))
            return $value;

        if (($steamProfile = $this->steam) && property_exists($steamProfile, 'avatarfull')) {
            $this->update(['avatar' => $steamProfile->avatarfull]);

            return $steamProfile->avatarfull;
        }

        foreach (static::$avatarSources as $getAvatar) {
            $avatar = $getAvatar($this);

            if (!empty($avatar))
                return $avatar;
        }

        return '/img/avatar.svg';
    }

    public function getNameAttribute($value)
    {
        if (empty($value))
            return $this->steam->personaname ?? 'Unknown';
        return $value;
    }

    public function getStatusAttribute()
    {
        $lastOnline = $this->last_online == null ? -1 : strtotime($this->last_online);
        if ($lastOnline > time() - (60 * 3)) {
            return 'online';
        } else if ($lastOnline > time() - (60 * 15)) {
            return 'away';
        } else {
            return 'offline';
        }
    }

    /**
     * @deprecated 2.14.0
     */
    public function isBannedOnServer($serverID, ?string $banScope = null)
    {
        if (!isset($banScope) || isset($banScope) && $banScope != 'none') {
            return Ban::where('offender_user_id', $this->id)->where(function ($q) use ($serverID, $banScope) {
                if (!isset($banScope) || $banScope == 'server') {
                    $q->where('server_id', $serverID)->where('scope', 'server')->orWhere('scope', 'global');
                }
            })->where(function ($q) {
                $q->whereRaw('expires > NOW()')->orWhereNull('expires');
            })->exists();
        }
        return false;
    }

    protected static function cacheSteamProfiles(Collection $users)
    {
        $container = Container::getInstance();
        $cache = $container->get(CacheRepository::class);

        $steamIds = $users
            ->map(static fn (User $user) => $user->getExternalAccountId('steam'))
            ->filter(static fn (?string $steamId) => !empty($steamId) &&
                !$cache->has("users:external_accounts:steam:profiles:{$steamId}"))
            ->toArray();

        if (!empty($steamIds)) {
            $steamApiKey = $container->get(ConfigRepository::class)->get('steam_api_key');

            try {
                $response = (new Client())->get("https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/?key={$steamApiKey}&steamids=" . implode(',', $steamIds));
                $body = json_decode($response->getBody(), true);
                $players = (new Collection($body['response']['players']))->keyBy('steamid');

                foreach ($steamIds as $steamId)
                    $cache->put("users:external_accounts:steam:profiles:{$steamId}", $players->get($steamId) ?? false, 604800);
            } catch (GuzzleException $exception) {
                $container->get(LoggerInterface::class)->error('Steam API request failed', ['exception' => $exception]);
            }
        }
    }

    /**
     * Cache data that isn't obtainable from the database for multiple users at once.
     */
    public static function cache(Collection $users)
    {
        $users = $users->filter(function ($user) {
            return $user->getAttributeFromArray('avatar') === null &&
                $user->getExternalAccount('steam');
        });

        self::cacheSteamProfiles($users);
    }

    protected static $userMergeCallbacks = [];

    /**
     * Registers a callback to be executed when merging users.
     *
     * @param callable(User $sourceUser, User $targetUser): void $callback Merges data referencing the given users.
     *                                                                     May throw an exception to reject the merge.
     */
    public static function registerMergeCallback(callable $callback): void
    {
        static::$userMergeCallbacks[] = $callback;
    }

    /**
     * Update foreign keys on related model records to point to the given target user and delete this user.
     *
     * @param ?string $sourceId The account source intended to be effectively linked with, if any.
     */
    function merge(User $targetUser, ?string $sourceId = null): bool
    {
        if ($this->is($targetUser))
            return false;

        // Require the target user to be unlinked when merging with a specific account source.
        if (!empty($sourceId) && $targetUser->getExternalAccount($sourceId) !== null)
            return false;

        $doMerge = function () use ($targetUser) {
            $userIdAttributes = ['user_id' => $targetUser->id];

            $this->auditLogs(true)
                ->update($userIdAttributes);
            $this->auditLogs(false)
                ->update(['auditable_user_id' => $targetUser->id]);

            $this->bans()->update(['offender_user_id' => $targetUser->id]);
            $this->issuedBans()->update(['admin_user_id' => $targetUser->id]);

            $this->notifications()
                ->update($userIdAttributes);

            $this->userRoles()
                ->whereNotIn('rid', $targetUser->userRoles()->pluck('rid'))
                ->update($userIdAttributes);
            $this->userRevokedRoles()
                ->whereNotIn(
                    'rid',
                    $targetUser->userRoles()->pluck('rid')
                        ->merge($targetUser->userRevokedRoles()->pluck('rid'))
                )
                ->update($userIdAttributes);

            $this->storePackagePurchases()->update($userIdAttributes);

            $targetUser->update([
                'created' => min($this->created, $targetUser->created),
                'last_played' => max($this->last_played, $targetUser->last_played)
            ]);

            // Update all non-colliding external accounts, letting the rest cascade delete.
            $this->externalAccounts()
                ->whereNotIn('source_id', $targetUser->externalAccounts->pluck('source_id'))
                ->update($userIdAttributes);

            foreach (static::$userMergeCallbacks as $callback)
                $callback($this, $targetUser);

            return $this->delete();
        };

        if (!DB::transaction($doMerge))
            return false;

        static::$dispatcher->dispatch(new Merged($this, $targetUser->refresh()));

        return true;
    }
}
