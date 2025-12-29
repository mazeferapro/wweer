<?php

namespace App\Models\Games;

class Unturned extends SteamGame
{
    protected static string $name = 'Unturned';
    protected static int $steamAppId = 304930;

    protected static ?string $rconClass = null;
}
