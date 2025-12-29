<?php

namespace App\Events;

use App\Models\Role;

class RoleDeleting
{
    public $role;

    public function __construct(Role $role)
    {
        $this->role = $role;
    }
}
