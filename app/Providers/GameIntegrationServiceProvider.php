<?php

namespace App\Providers;

use App\Models\Games\{
    ArkSurvivalAscended,
    ArkSurvivalEvolved,
    Arma3,
    CounterStrikeGlobalOffensive,
    DayZ,
    GarrysMod,
    Rust,
    TeamFortress2,
    Unturned,
};
use App\Models\Server;
use App\Services\SteamWebApiQuery;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

class GameIntegrationServiceProvider extends BaseServiceProvider
{
    public function boot(ConfigRepository $config): void
    {
        Server::setGame('arksa', ArkSurvivalAscended::class);
        Server::setGame('ark', ArkSurvivalEvolved::class);
        Server::setGame('arma3', Arma3::class);
        Server::setGame('csgo', CounterStrikeGlobalOffensive::class);
        Server::setGame('dayz', DayZ::class);
        Server::setGame('gmod', GarrysMod::class);
        Server::setGame('rust', Rust::class);
        Server::setGame('tf2', TeamFortress2::class);
        Server::setGame('unturned', Unturned::class);

        SteamWebApiQuery::setApiKey($config->get('steam_api_key'));
    }
}
