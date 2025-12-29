<?php

namespace App\Events\Auth;

use App\Models\User;
use App\Services\Auth as AuthService;

class Logout extends Auth
{
    public User $user;
    public string $sessionId;

    public function __construct(AuthService $auth, User $user, string $sessionId)
    {
        parent::__construct($auth);
        $this->user = $user;
        $this->sessionId = $sessionId;
    }
}
