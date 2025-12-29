<?php

namespace App\Events\User;

use App\Models\UserExternalAccount;

/**
 * External account added to a user.
 */
class ExternalAccountLinked
{
    public UserExternalAccount $externalAccount;

    public function __construct(UserExternalAccount $externalAccount)
    {
        $this->externalAccount = $externalAccount;
    }
}
