<?php

namespace App\Events\Auth;

use App\Models\User;
use App\Services\Auth as AuthService;
use Hybridauth\Adapter\AdapterInterface;

/**
 * Authenticated using a provider.
 *
 * May already be logged in.
 */
class Authenticated extends Auth
{
    public string $provider;
    public AdapterInterface $adapter;

    public function __construct(AuthService $auth, string $provider, AdapterInterface $adapter)
    {
        parent::__construct($auth);
        $this->provider = $provider;
        $this->adapter = $adapter;
    }
}
