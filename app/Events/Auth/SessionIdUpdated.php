<?php

namespace App\Events\Auth;

use App\Services\Auth as AuthService;

class SessionIdUpdated extends Auth
{
    public string $originalSessionId;

    public function __construct(AuthService $auth, string $originalSessionId)
    {
        parent::__construct($auth);
        $this->originalSessionId = $originalSessionId;
    }
}
