<?php

namespace App\Models;

class RolePermission extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $visible = ['type'];
}
