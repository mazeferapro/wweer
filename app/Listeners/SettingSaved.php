<?php

namespace App\Listeners;

use App\Events\SettingSaved as Event;

class SettingSaved
{
    public function handle(Event $event)
    {
        global $container;
        if ($event->setting->category === 'localization') {
            $container->cache->forget('lang');
        }
    }
}
