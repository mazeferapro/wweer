<?php

namespace App\Models;

class StorePackageCategory extends Model
{
    public $timestamps = false;

    protected $fillable = ['id', 'server_id', 'name', 'order'];

    public function server()
    {
        return $this->hasOne(Server::class);
    }
}
