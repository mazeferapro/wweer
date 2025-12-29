<?php

namespace App\Events\User;

use App\Models\User;

class Merged
{
    public User $sourceUser;
    public User $targetUser;

    public function __construct(User $sourceUser, User $targetUser)
    {
        $this->sourceUser = $sourceUser;
        $this->targetUser = $targetUser;
    }
}
