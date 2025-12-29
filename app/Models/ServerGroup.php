<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class ServerGroup extends BaseModel
{
    public $timestamps = false;

    protected $fillable = ['id', 'name', 'order'];

    public function servers()
    {
        return $this->hasManyThrough(Server::class, ServerGroupServer::class, 'server_group_id', 'id', 'id', 'server_id');
    }

    public function excludedRoles()
    {
        return $this->hasManyThrough(Role::class, RoleExcludedServerGroup::class, 'server_group_id', 'rid', 'id', 'role_id');
    }

    public function excludeRole(Role $role): RoleExcludedServerGroup
    {
        return RoleExcludedServerGroup::firstOrCreate([
            'role_id' => $role->getKey(),
            'server_group_id' => $this->getKey(),
        ]);
    }

    public function roles(): Builder
    {
        return Role::disableCache()->notExcludedFromServerGroup($this);
    }
}
