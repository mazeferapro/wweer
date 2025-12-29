<?php

namespace App\Models;

class ServerGroupServer extends Model
{
    protected $primaryKey = 'server_group_id';
    public $timestamps = false;
    protected $guarded = [];

    public function serverGroup()
    {
        return $this->belongsTo(ServerGroup::class);
    }

    public function server()
    {
        return $this->hasOne(Server::class);
    }
}
