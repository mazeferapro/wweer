<?php

namespace App\Listeners\Auth;

use App\Events\Auth\SessionIdUpdated as Event;
use App\Models\WebPushSubscription;

/**
 * Updates session identifiers to web push subscriptions associated with sessions.
 */
class UpdateWebPushSubscription
{
    public function handle(Event $event)
    {
        WebPushSubscription::where([
            'session_id' => $event->originalSessionId,
        ])->update([
            'session_id' => $event->auth->sessionId(),
        ]);
    }
}
