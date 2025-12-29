<?php

namespace App\Events;

use App\Models\UserRole;

class UserRoleCreated
{
    public $userRole;

    public function __construct(UserRole $userRole)
    {
        $this->userRole = $userRole;
    }
}
