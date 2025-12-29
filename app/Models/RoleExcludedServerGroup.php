<?php

namespace App\Models;

class RoleExcludedServerGroup extends BaseModel
{
    protected $primaryKey = 'role_id';
    public $timestamps = false;
    protected $guarded = [];

    public function serverGroup()
    {
        return $this->hasOne(ServerGroup::class, 'id', 'server_group_id');
    }
}
