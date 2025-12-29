<?php

namespace App\Events;

use App\Models\Ban;

class BanCreated
{
    public $ban;

    public function __construct(Ban $ban)
    {
        $this->ban = $ban;
    }
}
