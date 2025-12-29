<?php

namespace App\Models\Games;

class DayZ extends SteamGame
{
    protected static string $name = 'DayZ';
    protected static int $steamAppId = 221100;

    protected static ?string $rconClass = null;
}
