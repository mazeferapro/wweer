<?php

namespace App\Models;

use App\Events\BanCreated;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class Ban extends BaseModel
{
    public $timestamps = false;

    protected $fillable = ['id', 'scope', 'server_id', 'server_group_id', 'offender_user_id', 'created', 'expires', 'reason', 'admin_user_id'];

    protected $dates = ['created', 'expires'];

    protected $dispatchesEvents = [
        'created' => BanCreated::class,
    ];

    public const SCOPE_GLOBAL = 'global';
    public const SCOPE_SERVER = 'server';
    public const SCOPE_SERVER_GROUP = 'server_group';
    public const SCOPE_WEB = 'web';

    public function server()
    {
        return $this->belongsTo(Server::class);
    }

    public function serverGroup()
    {
        return $this->belongsTo(ServerGroup::class);
    }

    public function user()
    {
        return $this->offender();
    }

    public function offender()
    {
        return $this->hasOne(User::class, 'id', 'offender_user_id');
    }

    public function admin()
    {
        return $this->hasOne(User::class, 'id', 'admin_user_id');
    }

    public function getExpiredAttribute()
    {
        return $this->expires !== null && Carbon::now()->gte($this->expires);
    }

    /**
     * Scope a query to only include bans which are currently active.
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereRaw('expires > NOW()')
            ->orWhere->permanent();
    }

    /**
     * Scope a query to only include bans which are permanent.
     */
    public function scopePermanent(Builder $query): void
    {
        $query->whereNull('expires');
    }

    /**
     * Scope a query to only include bans which apply on a server.
     */
    public function scopeServer(Builder $query, Server $server, ?string $enforcedScope = null): void
    {
        $enforcedScope ??= $server->ban_scope ?? Server::BAN_SCOPE_SERVER;

        if ($enforcedScope === Server::BAN_SCOPE_NONE)
            // Scope the query to not return any results; the ID cannot be null.
            $query->where('id', null);

        else if ($enforcedScope === Server::BAN_SCOPE_ANY)
            return;

        else if ($enforcedScope === Server::BAN_SCOPE_SERVER)
            $query->where('scope', static::SCOPE_SERVER)
                ->where('server_id', $server->id)
                ->orWhere('scope', static::SCOPE_SERVER_GROUP)
                ->whereIn('server_group_id', $server->groups()->pluck('id'))
                ->orWhere('scope', static::SCOPE_GLOBAL);
    }
}
