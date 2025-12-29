<?php

namespace App\Models\Games;

class ArkSurvivalAscended extends SteamGame
{
    protected static string $name = 'ARK: Survival Ascended';
    protected static int $steamAppId = 2399830;

    protected static ?string $tcpQueryClass = null;
    protected static ?string $udpQueryClass = null;
}
