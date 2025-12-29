<?php

namespace App\Models\Games;

use App\Services\SteamWebApiQuery;
use Kekalainen\GameRQ\Query\SourceQuery;
use Kekalainen\GameRQ\Rcon\SourceRcon;

abstract class SteamGame extends Game
{
    protected static int $steamAppId;

    protected static string $accountSourceId = 'steam';

    protected static ?string $tcpQueryClass = SteamWebApiQuery::class;
    protected static ?string $udpQueryClass = SourceQuery::class;

    protected static ?string $rconClass = SourceRcon::class;

    public static function getImageUrl(): string
    {
        return 'https://cdn.steamstatic.com/steam/apps/' . static::$steamAppId . '/header.jpg';
    }
}
