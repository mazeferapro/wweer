<?php

namespace App\Events\Auth;

use App\Services\Auth as AuthService;

abstract class Auth
{
    public AuthService $auth;

    public function __construct(AuthService $auth)
    {
        $this->auth = $auth;
    }
}
