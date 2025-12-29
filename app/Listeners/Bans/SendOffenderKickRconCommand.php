<?php

namespace App\Listeners\Bans;

use App\Events\BanCreated as Event;

class SendOffenderKickRconCommand
{
    public function handle(Event $event)
    {
        $ban = $event->ban;
        $server = $ban->server;

        if (!isset($server) || !$server->rconConfigured())
            return;

        $command = $server->getConsoleCommand('kick', $ban->offender, $ban->reason ?? 'banned');

        if (!isset($command))
            return;

        $server->rconCommand($command);
    }
}
