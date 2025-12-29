<?php

namespace App\Models;

use App\Events\UserRoleCreated;

class UserRole extends Model
{
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = [];
    protected $dispatchesEvents = [
        'created' => UserRoleCreated::class,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function role()
    {
        return $this->hasOne(Role::class, 'rid', 'rid');
    }
}
