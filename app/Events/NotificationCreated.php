<?php

namespace App\Events;

use App\Models\Notification;

class NotificationCreated
{
    public $notification;

    public function __construct(Notification $notification)
    {
        $this->notification = $notification;
    }
}
