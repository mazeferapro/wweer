<?php

namespace App\Listeners;

use App\Events\NotificationCreated as Event;

class NotificationCreated
{
    public function handle(Event $event)
    {
        $event->notification->sendWebPush();
    }
}
