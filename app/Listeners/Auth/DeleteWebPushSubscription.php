<?php

namespace App\Listeners\Auth;

use App\Events\Auth\Logout as Event;
use App\Models\WebPushSubscription;

/**
 * Deletes a user's web push subscription associated with the session they logged out of.
 */
class DeleteWebPushSubscription
{
    public function handle(Event $event)
    {
        WebPushSubscription::where([
            'user_id' => $event->user->id,
            'session_id' => $event->sessionId,
        ])->delete();
    }
}
