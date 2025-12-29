<?php

namespace App\Models;

use App\Models\Games\Traits\HasGames;
use App\Services\Cache;
use App\Traits\HasMetadata;
use Carbon\Carbon;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Kekalainen\GameRQ\Query\QueryInterface;
use Psr\Log\LoggerInterface;

/**
 * @method static \Illuminate\Database\Eloquent\Builder integrationInactive()
 */
class Server extends Model
{
    use HasGames;
    use HasMetadata;

    protected $fillable = [
        'token', 'name', 'game', 'address', 'port', 'query_port', 'rcon_port', 'rcon_password',
        'ban_scope', 'default_ban_server_group_id', 'ban_log', 'role_sync', 'role_sync_create', 'token_restrict_address', 'poll_interval', 'image', 'rules',
        'visible', 'featured', 'order'
    ];

    protected $hidden = [
        'token', 'rcon_password', 'rcon_port',
        'ban_scope', 'default_ban_server_group_id', 'ban_log', 'role_sync', 'role_sync_create', 'token_restrict_address', 'poll_interval',
        'metadata', 'token_last_used_at', 'created_at', 'updated_at'
    ];

    protected $casts = [
        'ban_log' => 'boolean',
        'role_sync_create' => 'boolean',
        'token_restrict_address' => 'boolean',
        'poll_interval' => 'integer',
        'token_last_used_at' => 'datetime',
    ];

    protected $auditIgnored = [
        'metadata',
        'token_last_used_at',
    ];

    protected $webhookIgnored = ['token_last_used_at'];

    public const BAN_SCOPE_ANY = 'any';
    public const BAN_SCOPE_NONE = 'none';
    public const BAN_SCOPE_SERVER = 'server';

    protected const QUERY_CACHE_KEY = 'api_servers';
    protected const QUERY_CACHE_TTL = 120;
    protected const QUERY_LOCK_TTL = 10;

    protected static function boot()
    {
        parent::boot();

        static::saving(function (Server $model) {
            if ($model->isDirty('token'))
                $model->token_last_used_at = null;

            if ($model->isDirty($model->getFillable()))
                $model->setMetadatum('integration_settings_updated_at', $model->freshTimestamp());
        });

        static::updated(function (Server $server) {
            if ($server->isClean(['game', 'address', 'query_port']))
                return;

            ($repository = Cache::getRepository())
                ->forget($server->getQueryCacheKey());

            (new Cache($repository))
                ->getLock("{$server->getQueryCacheKey()}:lock", static::QUERY_LOCK_TTL)
                ->forceRelease();
        });
    }

    public function getAccountSourceIdAttribute(): ?string
    {
        if (!($game = $this->getGame()))
            return null;

        return $game->getAccountSourceId();
    }

    public function getImageUrlAttribute(): string
    {
        if (isset($this->image) && !empty($this->image))
            return $this->image;

        $game = $this->getGame();
        return $game ? $game::getImageUrl() : '';
    }

    public function groups()
    {
        return $this->hasManyThrough(ServerGroup::class, ServerGroupServer::class, 'server_id', 'id', 'id', 'server_group_id');
    }

    public function defaultBanServerGroup()
    {
        return $this->hasOne(ServerGroup::class, 'id', 'default_ban_server_group_id');
    }

    public function packages()
    {
        return $this->hasMany(StorePackage::class);
    }

    /**
     * Attempts to resolve the IP address of this server.
     */
    public function resolveIpAddress(): ?string
    {
        if (!isset($this->address))
            return null;

        if (filter_var($this->address, FILTER_VALIDATE_IP))
            return $this->address;

        if (filter_var($this->address, FILTER_VALIDATE_DOMAIN))
            return dns_get_record($this->address, DNS_A)[0]['ip'] ?? null;

        return null;
    }

    protected function getQueryCacheKey(): string
    {
        return static::QUERY_CACHE_KEY . ':' . $this->id;
    }

    /**
     * Returns whether this server is configured to be queried.
     */
    public function queryConfigured(): bool
    {
        $attributes = ['address', 'query_port'];
        return !in_array(null, $this->only($attributes), true);
    }

    /**
     * Returns a query class for this server, if available.
     */
    protected function getQuery(): ?QueryInterface
    {
        if (!$this->queryConfigured())
            return null;

        if (!($game = $this->getGame()))
            return null;

        $preferTcp = Setting::getByCategory('servers')
            ->get('query_prefer_tcp', false);

        return $game::getQuery($preferTcp);
    }

    public static function queryServers(Collection $servers): Collection
    {
        if (empty($servers))
            return $servers;

        $cache = Cache::getRepository();
        $results = [];

        foreach ($servers->shuffle() as $server) {
            if (!$server instanceof static)
                continue;

            $cacheKey = $server->getQueryCacheKey();
            $lock = (new Cache($cache))
                ->getLock("{$cacheKey}:lock", static::QUERY_LOCK_TTL);

            if ($lock && !Cache::acquireLock($lock, static::QUERY_LOCK_TTL))
                continue;

            if ($cache->has($cacheKey)) {
                if ($lock) $lock->release();

                if ($result = $cache->get($cacheKey))
                    $results[$server->id] = $result;

                continue;
            }

            if (!($query = $server->getQuery())) {
                $cache->put($cacheKey, false, static::QUERY_CACHE_TTL);

                if ($lock) $lock->release();

                continue;
            }

            try {
                $query->connect($server->address, $server->query_port);

                $results[$server->id] = $query->info();
            } catch (\Throwable $throwable) {
                static::getLogger()
                    ->error("Server query failed for server \"{$server['name']}\"", ['exception' => $throwable]);
            } finally {
                $cache->put($cacheKey, $results[$server->id] ?? false, static::QUERY_CACHE_TTL);

                if ($lock) $lock->release();

                $query->disconnect();
            }
        }

        return $servers->each(function (Server $server) use ($results) {
            if (!array_key_exists($server->id, $results))
                return;

            if (array_key_exists('map', $result = $results[$server->id]))
                $server['map'] = $result['map'];

            $server['players'] = $result['players'];
            $server['maxplayers'] = $result['maxplayers'];
        });
    }

    public function hasQueryResultsCached(): bool
    {
        return Cache::getRepository()
            ->has($this->getQueryCacheKey());
    }

    /**
     * Returns the time the server's integration settings were last modified.
     */
    public function getIntegrationSettingsUpdatedAt(): Carbon
    {
        return Carbon::createFromTimeString(
            $this->getMetadatum('integration_settings_updated_at', $this->updated_at)
        );
    }

    /**
     * Updates the last use timestamp of this server's token to the current time.
     */
    public function touchToken(): bool
    {
        if ($this->token === null)
            return false;

        $this->token_last_used_at = Carbon::now();
        return $this->save();
    }

    /**
     * Scope a query to only include servers which have not
     * accessed the game integration endpoints recently.
     */
    public function scopeIntegrationInactive(Builder $query, int $minutes = 5): void
    {
        $query->where('token_last_used_at', '<', $this->freshTimestamp()->subMinutes($minutes))
            ->orWhereNull('token_last_used_at');
    }

    /**
     * Returns the time the server last requested the poll endpoint.
     *
     * Falls back to the polling interval.
     */
    public function getLastPolledAt(): Carbon
    {
        $timeString = $this->getMetadatum('last_polled_at');

        if (isset($timeString))
            return Carbon::createFromTimeString($timeString);

        return Carbon::now()
            ->subSeconds($this->poll_interval);
    }

    /**
     * Updates the last poll timestamp of this server to the current time.
     */
    public function touchPoll(): bool
    {
        $this->setMetadatum('last_polled_at', $this->freshTimestamp());

        return $this->save();
    }

    /**
     * Returns whether this server is configured to access a remote console.
     */
    public function rconConfigured(): bool
    {
        return $this->address !== null &&
            $this->rcon_port !== null &&
            $this->rcon_password !== null;
    }

    public function rconCommand(string $command)
    {
        if (!$this->rconConfigured())
            return;

        $game = $this->getGame();
        $rcon = $game ? $game::getRcon() : null;

        if (!$rcon)
            return [
                'success' => false,
                'data' => "No RCON class specified for game \"{$this->game}\"."
            ];

        try {
            $rcon->connect($this->address, $this->rcon_port, $this->rcon_password);

            $response = $rcon->command($command);

            return [
                'success' => true,
                'data' => $response
            ];
        } catch (\Throwable $throwable) {
            static::getLogger()
                ->error('RCON command execution failed', ['exception' => $throwable]);

            return [
                'success' => false,
                'data' => $throwable->getMessage()
            ];
        } finally {
            $rcon->disconnect();
        }
    }

    /**
     * Resolves the requested console command for this server's game.
     */
    public function getConsoleCommand(string $name, ...$args): ?string
    {
        $game = $this->getGame();

        if (!isset($game))
            return null;

        return $game::getConsoleCommand($name, ...$args);
    }

    /**
     * Resolves the requested RCON command for this server's game.
     *
     * @deprecated 2.14.0
     */
    public function getRconCommand(string $name, ...$args): ?string
    {
        return $this->getConsoleCommand($name, ...$args);
    }

    /**
     * Returns whether roles should be sent to the server for synchronization.
     */
    public function roleSyncReceive(): bool
    {
        return in_array($this->role_sync, ['true', 'receive']);
    }

    /**
     * Returns whether roles should be received from the server for synchronization.
     */
    public function roleSyncSend(): bool
    {
        return in_array($this->role_sync, ['true', 'send']);
    }

    /**
     * Returns whether roles should be created on the server during synchronization.
     */
    public function roleSyncCreate(): bool
    {
        return $this->role_sync_create ?? false;
    }

    public function scopeVisible(Builder $query)
    {
        return $query->where('visible', 1);
    }

    public function scopeFeatured(Builder $query)
    {
        return $query->where('featured', 1);
    }

    protected static function getLogger(): LoggerInterface
    {
        return Container::getInstance()
            ->get(LoggerInterface::class);
    }
}
