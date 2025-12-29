<?php

namespace App\Models;

use App\Events\UserRevokedRoleCreated;

/**
 * A role the associated user has previously had.
 * 
 * Used during role sync to determine whether to grant the role locally or revoke it remotely.
 */
class UserRevokedRole extends UserRole
{
    protected $dispatchesEvents = [
        'created' => UserRevokedRoleCreated::class,
    ];
}
