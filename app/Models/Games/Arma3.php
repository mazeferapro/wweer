<?php

namespace App\Models\Games;

class Arma3 extends SteamGame
{
    protected static string $name = 'Arma 3';
    protected static int $steamAppId = 107410;

    protected static ?string $rconClass = null;
}
