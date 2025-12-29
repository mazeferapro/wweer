<?php

namespace App\Events;

use App\Models\UserRevokedRole;

class UserRevokedRoleCreated
{
    public $userRevokedRole;

    public function __construct(UserRevokedRole $userRevokedRole)
    {
        $this->userRevokedRole = $userRevokedRole;
    }
}
