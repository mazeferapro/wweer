<?php

namespace App\Models;

use App\Events\RoleCreated;
use App\Events\RoleDeleting;
use App\Events\RoleSaving;
use App\Events\RoleUpdated;
use Illuminate\Database\Eloquent\Builder;

class Role extends Model
{
    protected $primaryKey = 'rid';

    public $timestamps = false;

    protected $fillable = ['name', 'ingame_equivalent', 'color', 'icon', 'order'];

    protected $dispatchesEvents = [
        'created' => RoleCreated::class,
        'deleting' => RoleDeleting::class,
        'saving' => RoleSaving::class,
        'updated' => RoleUpdated::class,
    ];

    public $ignoreSavingEvent;

    protected static function booted()
    {
        static::creating(function (Role $role) {
            $role->order = $role->order ?? Role::count() + 1;
        });

        static::addGlobalScope('order', static fn (Builder $builder) => $builder->orderBy('order', 'asc'));
    }

    public function permissions()
    {
        return $this->hasMany(RolePermission::class, 'rid', 'rid');
    }

    public function serverGroups(): Builder
    {
        return ServerGroup::whereDoesntHave(
            'excludedRoles',
            fn ($query) => $query->where('role_id', $this->rid)
        );
    }

    public function excludedServerGroups()
    {
        return $this->hasMany(RoleExcludedServerGroup::class, 'role_id', 'rid');
    }

    public function scopeNotExcludedFromServerGroup(Builder $query, ServerGroup $serverGroup)
    {
        return $query->whereDoesntHave(
            'excludedServerGroups',
            static fn ($query) => $query->whereHas(
                'serverGroup',
                static fn ($query) => $query->where('id', $serverGroup->id)
            )
        );
    }

    public function scopeNotExcludedFromServer(Builder $query, Server $server)
    {
        return $query->whereDoesntHave(
            'excludedServerGroups',
            static fn ($query) => $query->whereHas(
                'serverGroup',
                static fn ($query) => $query->whereHas(
                    'servers',
                    static fn ($query) => $query->where('id', $server->id)
                )
            )
        );
    }

    /**
     * Formats the provided string to a format supported by most games' role/group systems.
     */
    public static function formatIngameEquivalent(string $value): string
    {
        $value = \strtolower($value);
        $value = \preg_replace('/\s+/', '_', $value);
        return \preg_replace('/[^a-z0-9_-]/', '', $value);
    }

    public function setIngameEquivalentAttribute(string $value): void
    {
        $this->attributes['ingame_equivalent'] = static::formatIngameEquivalent($value);
    }

    public function getColorAttribute($value)
    {
        $color = $value ?? '007BFF';
        return "#$color";
    }

    public function setColorAttribute($value)
    {
        $this->attributes['color'] = str_replace('#', '', $value);
    }

    /**
     * Get all roles and pseudo-roles with permissions and excluded server groups.
     */
    public static function getExtended()
    {
        $roles = Role::orderBy('order', 'asc')->with(['permissions', 'excludedServerGroups'])->get();

        foreach ($roles as $role) {
            $role->setRelation('permissions', $role->permissions->keyBy('name'));
            $role->setRelation('excludedServerGroups', $role->excludedServerGroups->keyBy('server_group_id'));
        }

        $roles->push(...static::getPseudoRoles());

        return $roles;
    }

    public static function getPseudoRoles(): array
    {
        return [
            static::getEveryonePseudoRole(),
            static::getBannedPseudoRole(),
        ];
    }

    public static function getEveryonePseudoRole(): array
    {
        return [
            'rid' => 0,
            'name' => 'Everyone',
            'ingame_equivalent' => 'user',
            'color' => '#ABABAB',
            'icon' => 'fas fa-users',
            'order' => null,
            'permissions' => RolePermission::where('subject', 'everyone')->get()->keyBy('name')
        ];
    }

    public static function getBannedPseudoRole(): array
    {
        return [
            'rid' => -1,
            'name' => 'Banned',
            'ingame_equivalent' => 'user',
            'color' => '#FF0000',
            'icon' => 'fas fa-gavel',
            'order' => null,
            'permissions' => RolePermission::where('subject', 'banned')->get()->keyBy('name')
        ];
    }

    /**
     * Roles above in hierarchy.
     */
    public static function scopeAbove(Builder $query, ?Role $role)
    {
        if ($role && $role->order) return $query->where('order', '<=', $role->order)->where('rid', '!=', $role->rid);
    }

    /**
     * Roles below in hierarchy.
     */
    public static function scopeBelow(Builder $query, ?Role $role)
    {
        if ($role && $role->order) return $query->where('order', '>', $role->order);
    }
}
