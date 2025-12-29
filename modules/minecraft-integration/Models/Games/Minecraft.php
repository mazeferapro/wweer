<?php

namespace Modules\MinecraftIntegration\Models\Games;

use App\Models\Games\Game;
use App\Models\StorePackagePurchase;
use App\Models\User;
use Kekalainen\GameRQ\Query\GameSpy4Query;
use Kekalainen\GameRQ\Query\MinecraftQuery;
use Kekalainen\GameRQ\Rcon\SourceRcon;

class Minecraft extends Game
{
    protected static string $name = 'Minecraft';
    protected static string $imageUrl = '';

    protected static bool $integration = true;
    protected static string $accountSourceId = 'minecraft';

    protected static ?string $tcpQueryClass = MinecraftQuery::class;
    protected static ?string $udpQueryClass = GameSpy4Query::class;

    protected static ?string $rconClass = SourceRcon::class;

    public static function getConsoleCommands(): array
    {
        return [
            'kick' => static fn (User $user, string $reason) => "kick {$user->minecraft_uuid} \"{$reason}\"",
        ];
    }

    public static function getStorePackageActions(): array
    {
        // Escape sequence validity depends on the surrounding context; replace with similar characters instead.
        $replaceQuotes = static fn ($attribute) => str_replace("'", '‘', str_replace('"', '″', $attribute));

        return [
            'command' => [
                'type' => 'command',
                'resolver' => static fn (?string $payload, User $user, StorePackagePurchase $purchase) =>
                static::interpolateAttributeExpressions($payload, $purchase, $replaceQuotes),
                'input' => [
                    'icon' => 'fa-solid fa-terminal',
                    'label' => 'Console command',
                    'type' => 'text',
                    'placeholder' => 'say {user.name} ({user.minecraft_uuid}) redeemed package {package.name}',
                ],
            ],
        ];
    }
}
